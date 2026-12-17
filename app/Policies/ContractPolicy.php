<?php

namespace App\Policies;

use App\Models\ClientUser;
use App\Models\Contract;
use App\Models\User;

/**
 * Contrats des clients, gérés par les collaborateurs habilités (permissions « {action}-contracts »).
 */
class ContractPolicy
{
    public function viewAny(User|ClientUser $user): bool
    {
        return $this->cabinetCan($user, 'view-contracts');
    }

    public function view(User|ClientUser $user, Contract $contract): bool
    {
        return $this->cabinetCan($user, 'view-contracts');
    }

    public function create(User|ClientUser $user): bool
    {
        return $this->cabinetCan($user, 'create-contracts');
    }

    public function update(User|ClientUser $user, Contract $contract): bool
    {
        return $this->cabinetCan($user, 'update-contracts');
    }

    public function delete(User|ClientUser $user, Contract $contract): bool
    {
        return $this->cabinetCan($user, 'delete-contracts');
    }

    /**
     * Un contrat déjà résilié ne peut pas l'être une seconde fois.
     */
    public function terminate(User|ClientUser $user, Contract $contract): bool
    {
        return $this->cabinetCan($user, 'terminate-contracts') && $contract->terminated_on === null;
    }

    private function cabinetCan(User|ClientUser $user, string $permission): bool
    {
        return $user instanceof User && $user->can($permission);
    }
}
