<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSION = 'viewAll-tasks';

    /**
     * Rôles qui reçoivent la permission par défaut (mêmes valeurs que RolePermissionSeeder).
     *
     * @var list<string>
     */
    private const ROLES = ['manager', 'direction', 'administrateur'];

    /**
     * Crée la permission « Voir toutes les tâches » et la donne aux rôles par défaut,
     * sans toucher aux autres droits des rôles (contrairement à RolePermissionSeeder qui resynchronise tout).
     * Sur une base vide (tests, nouvelle installation), les rôles n'existent pas encore : les seeders s'en chargent.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate(self::PERMISSION, User::GUARD);

        foreach (self::ROLES as $roleName) {
            Role::query()->where('name', $roleName)->where('guard_name', User::GUARD)->first()
                ?->givePermissionTo(self::PERMISSION);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', self::PERMISSION)->where('guard_name', User::GUARD)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
