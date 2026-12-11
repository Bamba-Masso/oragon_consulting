<?php

namespace App\Policies;

use App\Models\ClientUser;
use App\Models\User;

/**
 * Gestion des utilisateurs du portail client, réservée aux collaborateurs du cabinet.
 */
class ClientUserPolicy
{
    public function viewAny(User|ClientUser $user): bool
    {
        return $this->cabinetCan($user, 'view-client-users');
    }

    public function view(User|ClientUser $user, ClientUser $clientUser): bool
    {
        return $this->cabinetCan($user, 'view-client-users');
    }

    public function create(User|ClientUser $user): bool
    {
        return $this->cabinetCan($user, 'create-client-users');
    }

    public function update(User|ClientUser $user, ClientUser $clientUser): bool
    {
        return $this->cabinetCan($user, 'update-client-users');
    }

    /**
     * Renvoyer les identifiants (nouveau mot de passe temporaire) à un compte actif.
     */
    public function resendCredentials(User|ClientUser $user, ClientUser $clientUser): bool
    {
        return $clientUser->is_active && $this->update($user, $clientUser);
    }

    /**
     * Désactiver l'accès : l'utilisateur ne peut plus se connecter au portail.
     */
    public function lock(User|ClientUser $user, ClientUser $clientUser): bool
    {
        return $clientUser->is_active && $this->cabinetCan($user, 'lock-client-users');
    }

    /**
     * Réactiver l'accès.
     */
    public function unlock(User|ClientUser $user, ClientUser $clientUser): bool
    {
        return ! $clientUser->is_active && $this->cabinetCan($user, 'unlock-client-users');
    }

    /**
     * Supprimer l'utilisateur du portail : réservé à l'administrateur, même si la permission est accordée à un autre rôle.
     */
    public function delete(User|ClientUser $user, ClientUser $clientUser): bool
    {
        return $this->cabinetCan($user, 'delete-client-users') && $user->hasRole(RolePolicy::ADMINISTRATOR_ROLE);
    }

    public function restore(User|ClientUser $user, ClientUser $clientUser): bool
    {
        return $this->cabinetCan($user, 'restore-client-users');
    }

    public function forceDelete(User|ClientUser $user, ClientUser $clientUser): bool
    {
        return false;
    }

    private function cabinetCan(User|ClientUser $user, string $permission): bool
    {
        return $user instanceof User && $user->can($permission);
    }
}
