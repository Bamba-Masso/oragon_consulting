<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * Permission nommée « {action}-{module} » (ex. « view-document-requests » : action « view », module « document-requests »).
 */
class Permission extends SpatiePermission
{
    use HasUuids;

    /**
     * Libellés des modules, dans l'ordre de présentation de la page « Rôles et permissions ».
     *
     * @var array<string, string>
     */
    public const MODULE_LABELS = [
        'folders' => 'Dossiers',
        'tasks' => 'Tâches',
        'documents' => 'Documents',
        'document-requests' => 'Demandes de pièces',
        'announcements' => 'Annonces',
        'organizations' => 'Organisations',
        'contracts' => 'Contrats',
        'services' => 'Services',
        'client-users' => 'Utilisateurs clients',
        'users' => 'Collaborateurs',
        'roles' => 'Rôles et permissions',
        'audit' => 'Journal d\'audit',
    ];

    /**
     * Libellés des actions, dans l'ordre de présentation.
     *
     * @var array<string, string>
     */
    public const ACTION_LABELS = [
        'view' => 'Consulter',
        'viewAll' => 'Voir tout',
        'create' => 'Créer',
        'update' => 'Modifier',
        'delete' => 'Supprimer',
        'terminate' => 'Résilier',
        'restore' => 'Restaurer',
        'assign' => 'Affecter',
        'upload' => 'Déposer',
        'download' => 'Télécharger',
        'publish' => 'Envoyer au client',
        'remind' => 'Relancer',
        'respond' => 'Répondre',
        'review' => 'Réviser',
        'approve' => 'Approuver',
        'lock' => 'Désactiver',
        'unlock' => 'Réactiver',
    ];

    /**
     * Modules qui ne se règlent pas depuis la page « Rôles et permissions » :
     * la gestion des rôles reste réservée au rôle Administrateur.
     *
     * @var list<string>
     */
    public const RESERVED_MODULES = ['roles'];

    /**
     * @return Attribute<string, never>
     */
    protected function action(): Attribute
    {
        return Attribute::get(fn (): string => Str::before($this->name, '-'));
    }

    /**
     * @return Attribute<string, never>
     */
    protected function module(): Attribute
    {
        return Attribute::get(fn (): string => $this->name === 'viewAll-folder' ? 'folders' : Str::after($this->name, '-'));
    }

    /**
     * @return Attribute<string, never>
     */
    protected function actionLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::ACTION_LABELS[$this->action] ?? $this->action);
    }

    public function isReserved(): bool
    {
        return in_array($this->module, self::RESERVED_MODULES, true);
    }
}
