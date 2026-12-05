<?php

namespace App\Policies;

use App\Models\ClientUser;
use App\Models\Service;
use App\Models\User;

/**
 * Catalogue des services, géré par les collaborateurs habilités (permissions « {action}-services »).
 */
class ServicePolicy
{
    public function viewAny(User|ClientUser $user): bool
    {
        return $this->cabinetCan($user, 'view-services');
    }

    public function create(User|ClientUser $user): bool
    {
        return $this->cabinetCan($user, 'create-services');
    }

    public function update(User|ClientUser $user, Service $service): bool
    {
        return $this->cabinetCan($user, 'update-services');
    }

    public function delete(User|ClientUser $user, Service $service): bool
    {
        return $this->cabinetCan($user, 'delete-services');
    }

    private function cabinetCan(User|ClientUser $user, string $permission): bool
    {
        return $user instanceof User && $user->can($permission);
    }
}
