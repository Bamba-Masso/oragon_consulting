<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Actions créées pour le module, comme pour les autres modules du cabinet (PermissionSeeder::BASE_ACTIONS).
     *
     * @var list<string>
     */
    private const ACTIONS = ['view', 'create', 'update', 'delete', 'restore', 'print', 'printList', 'lock', 'unlock'];

    /**
     * Droits donnés par défaut (mêmes valeurs que RolePermissionSeeder).
     *
     * @var array<string, list<string>>
     */
    private const GRANTS = [
        'administrateur' => ['view', 'create', 'update', 'delete'],
        'direction' => ['view', 'create', 'update', 'delete'],
    ];

    /**
     * Crée les permissions « Annonces » et les donne à l'administrateur et à la direction,
     * sans toucher aux autres droits des rôles (contrairement à RolePermissionSeeder qui resynchronise tout).
     * Sur une base vide (tests, nouvelle installation), les rôles n'existent pas encore : les seeders s'en chargent.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ACTIONS as $action) {
            Permission::findOrCreate("{$action}-announcements", User::GUARD);
        }

        foreach (self::GRANTS as $roleName => $actions) {
            Role::query()->where('name', $roleName)->where('guard_name', User::GUARD)->first()
                ?->givePermissionTo(array_map(fn (string $action): string => "{$action}-announcements", $actions));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'like', '%-announcements')->where('guard_name', User::GUARD)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
