<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration {
    /**
     * Permissions du module Contrats (mêmes valeurs que PermissionSeeder).
     *
     * @var list<string>
     */
    private const PERMISSIONS = ['view-contracts', 'create-contracts', 'update-contracts', 'delete-contracts', 'terminate-contracts'];

  
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, User::GUARD);
        }

        Role::query()
            ->with('permissions')
            ->where('name', 'administrateur')
            ->where('guard_name', User::GUARD)
            ->first()
                ?->givePermissionTo(self::PERMISSIONS);

        Role::query()
            ->with('permissions')
            ->where('guard_name', User::GUARD)
            ->whereHas('permissions', fn($query) => $query->where('name', 'view-organizations'))
            ->get()
            ->each(fn(Role $role) => $role->givePermissionTo('view-contracts'));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('guard_name', User::GUARD)->whereIn('name', self::PERMISSIONS)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
