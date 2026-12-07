<?php

namespace App\Providers;

use App\Models\Anomaly;
use App\Models\ClientUser;
use App\Models\Contract;
use App\Models\ContractService;
use App\Models\Document;
use App\Models\DocumentMessageAttachment;
use App\Models\DocumentRequest;
use App\Models\DocumentRequestMessage;
use App\Models\Folder;
use App\Models\FolderAssignment;
use App\Models\FolderStatusChange;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Priority;
use App\Models\Role;
use App\Models\Service;
use App\Models\Status;
use App\Models\StatusType;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\ActivityLogger;
use Spatie\Activitylog\Facades\CauserResolver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        /*
         * Alias stables stockés dans les colonnes polymorphes (model_has_roles.model_type,
         * documents.uploader_type, ...) : renommer une classe ne casse plus les données.
         */
        Relation::enforceMorphMap([
            'user' => User::class,
            'client_user' => ClientUser::class,
            'organization' => Organization::class,
            'role' => Role::class,
            'permission' => Permission::class,
            'status_type' => StatusType::class,
            'status' => Status::class,
            'priority' => Priority::class,
            'folder' => Folder::class,
            'folder_assignment' => FolderAssignment::class,
            'folder_status_change' => FolderStatusChange::class,
            'task' => Task::class,
            'task_checklist' => TaskChecklist::class,
            'task_comment' => TaskComment::class,
            'document' => Document::class,
            'document_request' => DocumentRequest::class,
            'document_request_message' => DocumentRequestMessage::class,
            'document_message_attachment' => DocumentMessageAttachment::class,
            'anomaly' => Anomaly::class,
            'contract' => Contract::class,
            'contract_service' => ContractService::class,
            'service' => Service::class,
        ]);

        Password::defaults(fn (): Password => $this->app->isProduction()
            ? Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()
            : Password::min(8));

        $this->recordAuthenticationActivity();
    }

    /**
     * Journal d'audit : l'auteur d'une action est le compte connecté sur l'espace de la requête
     * (le middleware auth:cabinet ou auth:client en fait le guard par défaut), sinon sur l'espace client.
     * Les connexions, déconnexions et tentatives échouées des deux espaces sont enregistrées ;
     * d'une tentative échouée on ne garde que l'identifiant saisi, jamais le mot de passe.
     */
    private function recordAuthenticationActivity(): void
    {
        CauserResolver::resolveUsing(fn (Model|int|string|null $subject = null): ?Model => $subject instanceof Model
            ? $subject
            : Auth::user() ?? Auth::guard(ClientUser::GUARD)->user());

        $authenticationLog = fn (): ActivityLogger => activity('auth')->withProperty('ip', request()->ip());

        Event::listen(function (Login $event) use ($authenticationLog): void {
            $authenticationLog()->causedBy($event->user)->performedOn($event->user)->event('login')->log('login');
        });

        Event::listen(function (Logout $event) use ($authenticationLog): void {
            if ($event->user instanceof Model) {
                $authenticationLog()->causedBy($event->user)->performedOn($event->user)->event('logout')->log('logout');
            }
        });

        Event::listen(function (Failed $event) use ($authenticationLog): void {
            $activity = $authenticationLog()
                ->causedByAnonymous()
                ->withProperty('login', $event->credentials['email'] ?? $event->credentials['username'] ?? null)
                ->event('failed_login');

            if ($event->user instanceof Model) {
                $activity->performedOn($event->user);
            }

            $activity->log('failed_login');
        });
    }
}
