<?php

namespace App\Policies;

use App\Models\ClientUser;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Pour les actions, le périmètre (Folder::isVisibleTo) est vérifié avant la permission :
 * hors périmètre, on répond 404 pour ne pas révéler l'existence du dossier.
 * « viewAll-folder » permet de consulter les fiches hors périmètre sans élargir les actions.
 * Un dossier terminé reste consultable, mais plus aucune action n'y est possible (403).
 */
class FolderPolicy
{
    private const ADMINISTRATOR_ROLE = 'administrateur';

    public const CLOSED_FOLDER_MESSAGE = 'Ce dossier est terminé : plus aucune action n\'est possible.';

    public const NOT_STARTED_FOLDER_MESSAGE = 'Ce dossier n\'a pas encore démarré : ses tâches ne peuvent pas encore être traitées.';

    /**
     * Accès à la liste des dossiers (à filtrer avec Folder::visibleTo()).
     */
    public function viewAny(User|ClientUser $user): bool
    {
        return $user->can('view-folders');
    }

    public function view(User|ClientUser $user, Folder $folder): Response
    {
        if ($user instanceof User && $user->can('viewAll-folder') && $user->can('view-folders')) {
            return Response::allow();
        }

        return $this->onFolder($user, $folder, 'view-folders');
    }

    public function create(User|ClientUser $user): bool
    {
        return $user instanceof User && $user->can('create-folders');
    }

    public function update(User|ClientUser $user, Folder $folder): Response
    {
        return $this->cabinetActionOnFolder($user, $folder, 'update-folders');
    }

    /**
     * Affecter ou retirer des collaborateurs du dossier.
     */
    public function assign(User|ClientUser $user, Folder $folder): Response
    {
        return $this->cabinetActionOnFolder($user, $folder, 'assign-folders');
    }

    /**
     * Passer le dossier en revue.
     */
    public function review(User|ClientUser $user, Folder $folder): Response
    {
        return $this->cabinetActionOnFolder($user, $folder, 'review-folders');
    }

    /**
     * Valider les livrables du dossier.
     */
    public function approve(User|ClientUser $user, Folder $folder): Response
    {
        return $this->cabinetActionOnFolder($user, $folder, 'approve-folders');
    }

    /**
     * Publier le dossier au client.
     */
    public function publish(User|ClientUser $user, Folder $folder): Response
    {
        return $this->cabinetActionOnFolder($user, $folder, 'publish-folders');
    }

    /**
     * Démarrer un dossier en attente.
     */
    public function start(User|ClientUser $user, Folder $folder): Response
    {
        return $this->statusChange($user, $folder, Folder::PENDING);
    }

    /**
     * Suspendre un dossier en cours (un problème est survenu).
     */
    public function suspend(User|ClientUser $user, Folder $folder): Response
    {
        return $this->statusChange($user, $folder, Folder::IN_PROGRESS);
    }

    /**
     * Reprendre un dossier suspendu.
     */
    public function resume(User|ClientUser $user, Folder $folder): Response
    {
        return $this->statusChange($user, $folder, Folder::SUSPENDED);
    }

    /**
     * Terminer un dossier en cours : c'est définitif.
     */
    public function close(User|ClientUser $user, Folder $folder): Response
    {
        return $this->statusChange($user, $folder, Folder::IN_PROGRESS);
    }

    /**
     * Ajouter une tâche au dossier.
     */
    public function addTask(User|ClientUser $user, Folder $folder): Response
    {
        return $this->cabinetActionOnFolder($user, $folder, 'create-tasks');
    }

    /**
     * Modifier une tâche du dossier.
     */
    public function updateTask(User|ClientUser $user, Folder $folder): Response
    {
        return $this->cabinetActionOnFolder($user, $folder, 'update-tasks');
    }

    /**
     * Changer la personne en charge d'une tâche du dossier.
     */
    public function assignTask(User|ClientUser $user, Folder $folder): Response
    {
        return $this->cabinetActionOnFolder($user, $folder, 'assign-tasks');
    }

    /**
     * Supprimer (logiquement) une tâche du dossier.
     */
    public function deleteTask(User|ClientUser $user, Folder $folder): Response
    {
        return $this->cabinetActionOnFolder($user, $folder, 'delete-tasks');
    }

    public function delete(User|ClientUser $user, Folder $folder): Response
    {
        return $this->cabinetActionOnFolder($user, $folder, 'delete-folders');
    }

    public function restore(User|ClientUser $user, Folder $folder): Response
    {
        return $this->cabinetActionOnFolder($user, $folder, 'restore-folders');
    }

    /**
     * Les dossiers ne sont jamais supprimés définitivement (conservation de l'historique).
     */
    public function forceDelete(User|ClientUser $user, Folder $folder): bool
    {
        return false;
    }

    /**
     * Changer le statut : réservé au responsable du dossier et à l'administrateur,
     * et seulement depuis le statut attendu.
     */
    private function statusChange(User|ClientUser $user, Folder $folder, string $expectedStatus): Response
    {
        if (! $folder->isVisibleTo($user)) {
            return Response::denyAsNotFound();
        }

        if (! $user instanceof User || ! ($folder->isManagedBy($user) || $user->hasRole(self::ADMINISTRATOR_ROLE))) {
            return Response::deny('Seuls le responsable du dossier et l\'administrateur peuvent changer son statut.');
        }

        if ($folder->isClosed()) {
            return Response::deny(self::CLOSED_FOLDER_MESSAGE);
        }

        return $folder->hasStatus($expectedStatus)
            ? Response::allow()
            : Response::deny('Ce changement n\'est pas possible au statut actuel du dossier.');
    }

    /**
     * Action réservée aux collaborateurs du cabinet, même si un client voit le dossier,
     * et impossible sur un dossier terminé.
     */
    private function cabinetActionOnFolder(User|ClientUser $user, Folder $folder, string $permission): Response
    {
        $response = $this->onFolder($user, $folder, $permission);

        if ($response->allowed() && $user instanceof ClientUser) {
            return Response::deny('Action réservée au cabinet.');
        }

        if ($response->allowed() && $folder->isClosed()) {
            return Response::deny(self::CLOSED_FOLDER_MESSAGE);
        }

        return $response;
    }

    private function onFolder(User|ClientUser $user, Folder $folder, string $permission): Response
    {
        if (! $folder->isVisibleTo($user)) {
            return Response::denyAsNotFound();
        }

        return $user->can($permission)
            ? Response::allow()
            : Response::deny('Vous n\'avez pas l\'autorisation d\'effectuer cette action.');
    }
}
