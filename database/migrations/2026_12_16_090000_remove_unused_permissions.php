<?php

use App\Models\ClientUser;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Permissions du cabinet qu'aucun écran ni aucune règle ne contrôle (module Anomalies reporté,
     * impressions, exports, tableaux de bord, etc.) : elles encombraient la page des rôles sans effet.
     *
     * @var array<string, list<string>>
     */
    private const CABINET_PERMISSIONS = [
        'organizations' => ['print', 'printList'],
        'client-users' => ['print', 'printList'],
        'users' => ['print', 'printList'],
        'roles' => ['view', 'create', 'delete', 'restore', 'print', 'printList', 'lock', 'unlock'],
        'folders' => ['print', 'printList', 'lock', 'unlock'],
        'tasks' => ['restore', 'print', 'printList', 'lock', 'unlock', 'complete'],
        'documents' => ['create', 'update', 'restore', 'print', 'printList', 'lock', 'unlock'],
        'document-requests' => ['delete', 'restore', 'print', 'printList', 'lock', 'unlock'],
        'anomalies' => ['view', 'create', 'update', 'delete', 'restore', 'print', 'printList', 'lock', 'unlock', 'review', 'resolve'],
        'dashboards' => ['view', 'create', 'update', 'delete', 'restore', 'print', 'printList', 'lock', 'unlock', 'export'],
        'audit' => ['create', 'update', 'delete', 'restore', 'print', 'printList', 'lock', 'unlock', 'export'],
        'announcements' => ['restore', 'print', 'printList', 'lock', 'unlock'],
        'services' => ['restore', 'print', 'printList', 'lock', 'unlock'],
    ];

    /**
     * Permissions du portail client sans effet.
     *
     * @var array<string, list<string>>
     */
    private const CLIENT_PERMISSIONS = [
        'portal' => ['view'],
        'comments' => ['view', 'create'],
    ];

    /**
     * Supprime ces permissions et les retire des rôles et des comptes qui les avaient,
     * sans toucher aux autres droits.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionIds = Permission::query()
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query->where('guard_name', User::GUARD)->whereIn('name', $this->names(self::CABINET_PERMISSIONS)))
                ->orWhere(fn ($query) => $query->where('guard_name', ClientUser::GUARD)->whereIn('name', $this->names(self::CLIENT_PERMISSIONS))))
            ->pluck('id');

        DB::transaction(function () use ($permissionIds): void {
            DB::table(config('permission.table_names.role_has_permissions'))->whereIn('permission_id', $permissionIds)->delete();
            DB::table(config('permission.table_names.model_has_permissions'))->whereIn('permission_id', $permissionIds)->delete();
            Permission::query()->whereIn('id', $permissionIds)->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Recrée les permissions, sans les redonner aux rôles.
     */
    public function down(): void
    {
        foreach ($this->names(self::CABINET_PERMISSIONS) as $name) {
            Permission::findOrCreate($name, User::GUARD);
        }

        foreach ($this->names(self::CLIENT_PERMISSIONS) as $name) {
            Permission::findOrCreate($name, ClientUser::GUARD);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Transforme ['folders' => ['print']] en ['print-folders'].
     *
     * @param  array<string, list<string>>  $modules
     * @return list<string>
     */
    private function names(array $modules): array
    {
        $names = [];

        foreach ($modules as $module => $actions) {
            foreach ($actions as $action) {
                $names[] = "{$action}-{$module}";
            }
        }

        return $names;
    }
};
