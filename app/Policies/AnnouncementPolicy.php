<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\ClientUser;
use App\Models\User;

/**
 * Annonces de la page d'accueil, gérées par les collaborateurs habilités (permissions « {action}-announcements »).
 */
class AnnouncementPolicy
{
    public function viewAny(User|ClientUser $user): bool
    {
        return $this->cabinetCan($user, 'view-announcements');
    }

    public function create(User|ClientUser $user): bool
    {
        return $this->cabinetCan($user, 'create-announcements');
    }

    /**
     * Modifier le texte de l'annonce, ou l'afficher / la masquer.
     */
    public function update(User|ClientUser $user, Announcement $announcement): bool
    {
        return $this->cabinetCan($user, 'update-announcements');
    }

    public function delete(User|ClientUser $user, Announcement $announcement): bool
    {
        return $this->cabinetCan($user, 'delete-announcements');
    }

    private function cabinetCan(User|ClientUser $user, string $permission): bool
    {
        return $user instanceof User && $user->can($permission);
    }
}
