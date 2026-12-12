<?php

namespace App\Policies;

use App\Models\ClientUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Rôles et permissions : page réservée au rôle Administrateur (et non à une permission,
 * qui pourrait être accordée à un autre rôle depuis cette même page).
 */
class RolePolicy
{
    public const ADMINISTRATOR_ROLE = 'administrateur';

    public function viewAny(User|ClientUser $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function view(User|ClientUser $user, Role $role): bool
    {
        return $this->isAdministrator($user);
    }

    /**
     * Les droits du rôle Administrateur ne se modifient pas : il doit toujours pouvoir revenir sur cette page.
     */
    public function update(User|ClientUser $user, Role $role): Response
    {
        if (! $this->isAdministrator($user)) {
            return Response::deny('Vous n\'avez pas l\'autorisation d\'effectuer cette action.');
        }

        return $role->name === self::ADMINISTRATOR_ROLE
            ? Response::deny('Les droits du rôle Administrateur ne peuvent pas être modifiés.')
            : Response::allow();
    }

    /**
     * Créer un rôle du cabinet.
     */
    public function create(User|ClientUser $user): bool
    {
        return $this->isAdministrator($user);
    }

    /**
     * Renommer un rôle du cabinet, sauf Administrateur. Le rôle du portail client est utilisé par l'application : il reste tel quel.
     */
    public function rename(User|ClientUser $user, Role $role): bool
    {
        return $this->isAdministrator($user)
            && $role->guard_name === User::GUARD
            && $role->name !== self::ADMINISTRATOR_ROLE;
    }

    /**
     * Supprimer un rôle du cabinet : mêmes exceptions que pour le renommer.
     */
    public function delete(User|ClientUser $user, Role $role): bool
    {
        return $this->rename($user, $role);
    }

    private function isAdministrator(User|ClientUser $user): bool
    {
        return $user instanceof User && $user->hasRole(self::ADMINISTRATOR_ROLE);
    }
}
