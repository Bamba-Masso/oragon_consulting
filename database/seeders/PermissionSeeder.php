<?php

namespace Database\Seeders;

use App\Models\ClientUser;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * @var array<string, list<string>>
     */
    private const CABINET_MODULES = [
        'organizations' => ['view', 'create', 'update', 'delete', 'restore', 'lock', 'unlock'],
        'client-users' => ['view', 'create', 'update', 'delete', 'restore', 'lock', 'unlock'],
        'contracts' => ['view', 'create', 'update', 'delete', 'terminate'],
        'users' => ['view', 'create', 'update', 'delete', 'restore', 'lock', 'unlock'],
        'roles' => ['update'],
        'folders' => ['view', 'viewAll', 'create', 'update', 'delete', 'restore', 'assign', 'review', 'approve', 'publish'],
        'tasks' => ['view', 'viewAll', 'create', 'update', 'delete', 'assign'],
        'documents' => ['view', 'delete', 'upload', 'download', 'publish'],
        'document-requests' => ['view', 'create', 'update', 'remind', 'respond'],
        'audit' => ['view'],
        'announcements' => ['view', 'create', 'update', 'delete'],
        'services' => ['view', 'create', 'update', 'delete'],
    ];

    /**
     * @var array<string, list<string>>
     */
    private const CLIENT_MODULES = [
        'folders' => ['view'],
        'documents' => ['view', 'download', 'upload'],
        'document-requests' => ['view', 'respond'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::CABINET_MODULES as $module => $actions) {
            foreach ($actions as $action) {
                Permission::findOrCreate("{$action}-{$module}", User::GUARD);
            }
        }

        Permission::findOrCreate('viewAll-folder', User::GUARD);

        foreach (self::CLIENT_MODULES as $module => $actions) {
            foreach ($actions as $action) {
                Permission::findOrCreate("{$action}-{$module}", ClientUser::GUARD);
            }
        }
    }
}
