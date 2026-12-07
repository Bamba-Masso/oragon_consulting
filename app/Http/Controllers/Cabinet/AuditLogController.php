<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Models\ClientUser;
use App\Models\Contract;
use App\Models\Folder;
use App\Models\Organization;
use App\Models\Priority;
use App\Models\Service;
use App\Models\Status;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

/**
 * Journal d'audit : actions enregistrées sur les deux espaces (créations, modifications, suppressions,
 * connexions), filtrables par période, auteur, module et action. Les consultations ne sont pas enregistrées.
 */
class AuditLogController extends Controller
{
    /**
     * Modules du journal (nom du journal : la table du modèle, ou « auth » pour les connexions).
     *
     * @var array<string, string>
     */
    private const MODULE_LABELS = [
        'organizations' => 'Organisations',
        'contracts' => 'Contrats',
        'contract_services' => 'Services du contrat',
        'services' => 'Catalogue des services',
        'folders' => 'Dossiers',
        'tasks' => 'Tâches',
        'documents' => 'Documents',
        'users' => 'Collaborateurs',
        'client_users' => 'Utilisateurs clients',
        'roles' => 'Rôles et permissions',
        'auth' => 'Connexions',
    ];

    /**
     * @var array<string, string>
     */
    private const EVENT_LABELS = [
        'created' => 'Création',
        'updated' => 'Modification',
        'deleted' => 'Suppression',
        'restored' => 'Restauration',
        'login' => 'Connexion',
        'logout' => 'Déconnexion',
        'failed_login' => 'Connexion échouée',
    ];

    /**
     * Libellés des champs affichés dans le détail d'une modification.
     *
     * @var array<string, string>
     */
    private const ATTRIBUTE_LABELS = [
        'name' => 'Nom',
        'legal_form' => 'Forme juridique',
        'registration_number' => 'Numéro RCCM',
        'tax_number' => 'NCC',
        'email' => 'E-mail',
        'phone' => 'Téléphone',
        'address' => 'Adresse',
        'city' => 'Ville',
        'is_active' => 'Actif',
        'tax_regime' => 'Régime d\'imposition',
        'tax_office' => 'Centre des impôts (CDI)',
        'teledeclarant_number' => 'Numéro télédéclarant (NTD)',
        'accounting_post' => 'Poste comptable',
        'activity' => 'Activité',
        'activity_code' => 'Code activité',
        'activity_started_on' => 'Début d\'activité',
        'last_declaration_on' => 'Dernière déclaration',
        'max_client_users' => 'Accès à l\'espace client',
        'organization_id' => 'Organisation',
        'number' => 'Code contrat',
        'type' => 'Type de contrat',
        'starts_on' => 'Date de début',
        'ends_on' => 'Date de fin',
        'terminated_on' => 'Date de résiliation',
        'service_id' => 'Service',
        'description' => 'Description',
        'status_id' => 'Statut',
        'priority_id' => 'Priorité',
        'reference' => 'Référence',
        'title' => 'Intitulé',
        'mission_type' => 'Type de mission',
        'period' => 'Période',
        'due_date' => 'Échéance',
        'closed_at' => 'Clôturé le',
        'team' => 'Équipe',
        'manager' => 'Responsable',
        'folder_id' => 'Dossier',
        'assigned_to' => 'Assignée à',
        'completed_at' => 'Terminée le',
        'original_filename' => 'Fichier',
        'category' => 'Catégorie',
        'confidentiality_level' => 'Confidentialité',
        'version' => 'Version',
        'is_published_to_client' => 'Envoyé au client',
        'published_at' => 'Envoyé le',
        'username' => 'Nom d\'utilisateur',
        'first_name' => 'Prénom',
        'last_name' => 'Nom',
        'job_title' => 'Fonction',
        'role' => 'Rôle',
        'granted_permissions' => 'Droits ajoutés',
        'revoked_permissions' => 'Droits retirés',
    ];

    /**
     * Champs qui contiennent l'identifiant d'un autre élément : la valeur affichée est son nom.
     *
     * @var list<string>
     */
    private const REFERENCE_ATTRIBUTES = ['organization_id', 'folder_id', 'service_id', 'status_id', 'priority_id', 'assigned_to'];

    public function index(Request $request): View
    {
        Gate::authorize('view-audit');

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'causer' => ['nullable', 'uuid'],
            'module' => ['nullable', 'string'],
            'event' => ['nullable', 'string'],
        ]) + ['from' => null, 'to' => null, 'causer' => null, 'module' => null, 'event' => null];

        $activities = Activity::query()
            ->with(['causer' => fn (MorphTo $query) => $query->withTrashed()])
            ->when($filters['from'], fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'], fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->when($filters['causer'], fn (Builder $query, string $causer) => $query
                ->where('causer_type', (new User)->getMorphClass())
                ->where('causer_id', $causer))
            ->when(array_key_exists((string) $filters['module'], self::MODULE_LABELS), fn (Builder $query) => $query->where('log_name', $filters['module']))
            ->when(array_key_exists((string) $filters['event'], self::EVENT_LABELS), fn (Builder $query) => $query->where('event', $filters['event']))
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $references = $this->referencedNames($activities->getCollection());

        return view('cabinet.audit.index', [
            'entries' => $activities->through(fn (Activity $activity): array => [
                'date' => $activity->created_at,
                'author' => $activity->causer?->full_name,
                'isClientAuthor' => $activity->causer instanceof ClientUser,
                'module' => self::MODULE_LABELS[$activity->log_name] ?? $activity->log_name,
                'event' => $activity->event,
                'eventLabel' => self::EVENT_LABELS[$activity->event] ?? $activity->event,
                'subject' => $activity->properties->get('label'),
                'login' => $activity->properties->get('login'),
                'ip' => $activity->properties->get('ip'),
                'changes' => $activity->event === 'updated' ? $this->changes($activity, $references) : [],
            ]),
            'filters' => $filters,
            'modules' => self::MODULE_LABELS,
            'events' => self::EVENT_LABELS,
            'collaborators' => User::withTrashed()->orderBy('last_name')->orderBy('first_name')->get()
                ->mapWithKeys(fn (User $user): array => [$user->id => $user->full_name]),
        ]);
    }

    /**
     * Champs modifiés, avec leur ancienne et leur nouvelle valeur mises en forme.
     *
     * @param  array<string, array<string, string>>  $references
     * @return list<array{label: string, old: string|null, new: string}>
     */
    private function changes(Activity $activity, array $references): array
    {
        $newValues = (array) $activity->properties->get('attributes', []);
        $oldValues = (array) $activity->properties->get('old', []);

        return collect($newValues)
            ->map(fn (mixed $value, string $attribute): array => [
                'label' => self::ATTRIBUTE_LABELS[$attribute] ?? Str::headline($attribute),
                'old' => array_key_exists($attribute, $oldValues) ? $this->formatValue($attribute, $oldValues[$attribute], $references) : null,
                'new' => $this->formatValue($attribute, $value, $references),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, array<string, string>>  $references
     */
    private function formatValue(string $attribute, mixed $value, array $references): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Oui' : 'Non';
        }

        if (is_array($value)) {
            return implode(', ', $value);
        }

        if (in_array($attribute, self::REFERENCE_ATTRIBUTES, true)) {
            return $references[$attribute][$value] ?? 'Élément supprimé';
        }

        $value = (string) $value;

        $enumLabel = match ($attribute) {
            'type' => Contract::TYPES[$value] ?? null,
            'tax_regime' => Organization::TAX_REGIMES[$value] ?? null,
            default => null,
        };

        if ($enumLabel !== null) {
            return $enumLabel;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $value) === 1) {
            $date = Carbon::parse($value)->timezone(config('app.timezone'));

            return str_ends_with($attribute, '_on') || $attribute === 'due_date'
                ? $date->format('d/m/Y')
                : $date->format('d/m/Y H:i');
        }

        return Str::limit($value, 150);
    }

    /**
     * Noms des éléments désignés par un identifiant dans les modifications de la page, en une requête par type.
     *
     * @param  Collection<int, Activity>  $activities
     * @return array<string, array<string, string>>
     */
    private function referencedNames(Collection $activities): array
    {
        $ids = collect(self::REFERENCE_ATTRIBUTES)->mapWithKeys(fn (string $attribute): array => [
            $attribute => $activities
                ->flatMap(fn (Activity $activity): array => [
                    $activity->properties->get('attributes')[$attribute] ?? null,
                    $activity->properties->get('old')[$attribute] ?? null,
                ])
                ->filter(fn (mixed $id): bool => is_string($id) && Str::isUuid($id))
                ->unique()
                ->values(),
        ]);

        return [
            'organization_id' => Organization::withTrashed()->whereKey($ids['organization_id'])->pluck('name', 'id')->all(),
            'folder_id' => Folder::withTrashed()->whereKey($ids['folder_id'])->pluck('reference', 'id')->all(),
            'service_id' => Service::query()->whereKey($ids['service_id'])->pluck('name', 'id')->all(),
            'status_id' => Status::query()->whereKey($ids['status_id'])->pluck('name', 'id')->all(),
            'priority_id' => Priority::query()->whereKey($ids['priority_id'])->pluck('label', 'id')->all(),
            'assigned_to' => User::withTrashed()->whereKey($ids['assigned_to'])->get()
                ->mapWithKeys(fn (User $user): array => [$user->id => $user->full_name])
                ->all(),
        ];
    }
}
