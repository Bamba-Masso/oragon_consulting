<?php

namespace Database\Seeders;

use App\Models\ClientUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Matrice rôles × permissions. Chaque exécution resynchronise les rôles
 * sur cette matrice : c'est la référence des droits par défaut.
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /*
         * DatabaseSeeder désactive les événements de modèle : le cache Spatie n'a donc
         * pas été invalidé à la création des permissions par PermissionSeeder.
         */
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::cabinetMatrix() as $roleName => $modules) {
            Role::findByName($roleName, User::GUARD)
                ->syncPermissions($this->expand($modules));
        }

        Role::findByName('administrateur', User::GUARD)
            ->givePermissionTo('viewAll-folder');

        foreach (self::clientMatrix() as $roleName => $modules) {
            Role::findByName($roleName, ClientUser::GUARD)
                ->syncPermissions($this->expand($modules));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @return array<string, array<string, list<string>>>
     */
    public static function cabinetMatrix(): array
    {
        return [
            'secretaire' => [
                'organizations' => ['view'],
                'contracts' => ['view'],
                'client-users' => ['view', 'create', 'update'],
                'folders' => ['view', 'create', 'update'],
                'tasks' => ['view', 'update'],
                'documents' => ['view', 'download', 'upload'],
                'document-requests' => ['view', 'create', 'update', 'remind'],
            ],
            'comptable' => [
                'folders' => ['view', 'create', 'update', 'review'],
                'tasks' => ['view', 'update'],
                'documents' => ['view', 'download', 'upload'],
            ],
            'fiscaliste' => [
                'folders' => ['view', 'create', 'update', 'review'],
                'tasks' => ['view', 'update'],
                'documents' => ['view', 'download', 'upload'],
            ],
            'financier' => [
                'folders' => ['view', 'create', 'update', 'review'],
                'tasks' => ['view', 'update'],
                'documents' => ['view', 'download', 'upload'],
            ],
            'auditeur' => [
                'organizations' => ['view'],
                'contracts' => ['view'],
                'client-users' => ['view'],
                'folders' => ['view', 'review'],
                'tasks' => ['view'],
                'documents' => ['view', 'download'],
                'audit' => ['view'],
            ],
            'manager' => [
                'organizations' => ['view'],
                'contracts' => ['view'],
                'client-users' => ['view', 'create', 'update'],
                'folders' => ['view', 'create', 'update', 'assign', 'review', 'approve', 'publish'],
                'tasks' => ['view', 'viewAll', 'create', 'update', 'assign'],
                'documents' => ['view', 'download', 'upload', 'publish'],
                'document-requests' => ['view', 'create', 'update', 'remind', 'respond'],
            ],
            'direction' => [
                'organizations' => ['view'],
                'contracts' => ['view'],
                'client-users' => ['view'],
                'users' => ['view', 'create', 'update'],
                'folders' => ['view', 'viewAll', 'review', 'approve', 'publish'],
                'tasks' => ['view', 'viewAll'],
                'documents' => ['view', 'download', 'publish'],
                'audit' => ['view'],
                'announcements' => ['view', 'create', 'update', 'delete'],
                'services' => ['view', 'create', 'update', 'delete'],
            ],
            'administrateur' => [
                'organizations' => ['view', 'create', 'update', 'delete', 'restore', 'lock', 'unlock'],
                'contracts' => ['view', 'create', 'update', 'delete', 'terminate'],
                'client-users' => ['view', 'create', 'update', 'delete', 'restore', 'lock', 'unlock'],
                'users' => ['view', 'create', 'update', 'delete', 'restore', 'lock', 'unlock'],
                'roles' => ['update'],
                'folders' => ['view', 'create', 'update', 'delete', 'restore', 'assign', 'review', 'approve', 'publish'],
                'tasks' => ['view', 'viewAll', 'create', 'update', 'delete', 'assign'],
                'documents' => ['view', 'delete', 'download', 'upload', 'publish'],
                'document-requests' => ['view', 'create', 'update', 'remind', 'respond'],
                'audit' => ['view'],
                'announcements' => ['view', 'create', 'update', 'delete'],
                'services' => ['view', 'create', 'update', 'delete'],
            ],
        ];
    }

    /**
     * @return array<string, array<string, list<string>>>
     */
    public static function clientMatrix(): array
    {
        return [
            'client' => [
                'folders' => ['view'],
                'documents' => ['view', 'download'],
                'document-requests' => ['view', 'respond'],
            ],
        ];
    }

    /**
     * Transforme ['folders' => ['view']] en ['view-folders'].
     *
     * @param  array<string, list<string>>  $modules
     * @return list<string>
     */
    private function expand(array $modules): array
    {
        $permissions = [];

        foreach ($modules as $module => $actions) {
            foreach ($actions as $action) {
                $permissions[] = "{$action}-{$module}";
            }
        }

        return $permissions;
    }
}
