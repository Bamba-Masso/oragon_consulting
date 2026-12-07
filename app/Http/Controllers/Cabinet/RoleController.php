<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Models\ClientUser;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Rôles et permissions (administrateur seulement) : liste des rôles et réglage des droits de chacun.
 * Un rôle ne reçoit que des permissions de son espace (cabinet ou client).
 */
class RoleController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Role::class);

        $usersCountByRole = DB::table(config('permission.table_names.model_has_roles'))
            ->select('role_id', DB::raw('count(*) as total'))
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        // Rôles du cabinet dans leur ordre habituel, puis le rôle client.
        $roles = Role::query()
            ->withCount('permissions')
            ->get()
            ->sortBy(fn (Role $role): int => $role->guard_name === ClientUser::GUARD
                ? PHP_INT_MAX
                : $this->position($role->name, Role::CABINET_LABELS))
            ->values();

        return view('cabinet.roles.index', [
            'roles' => $roles,
            'usersCountByRole' => $usersCountByRole,
        ]);
    }

    /**
     * Droits du rôle, regroupés par module : une case par action.
     */
    public function show(Role $role): View
    {
        Gate::authorize('view', $role);

        return view('cabinet.roles.show', [
            'role' => $role,
            'permissionsByModule' => $this->editablePermissions($role)
                ->groupBy('module')
                ->sortBy(fn (Collection $permissions, string $module): int => $this->position($module, Permission::MODULE_LABELS))
                ->map(fn (Collection $permissions): Collection => $permissions
                    ->sortBy(fn (Permission $permission): int => $this->position($permission->action, Permission::ACTION_LABELS))
                    ->values()),
            'grantedPermissions' => $role->permissions()->pluck('name')->all(),
            'usersCount' => DB::table(config('permission.table_names.model_has_roles'))->where('role_id', $role->id)->count(),
        ]);
    }

    /**
     * Remplace les droits réglables du rôle par la sélection ; les droits réservés qu'il détient sont conservés.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('update', $role);

        $editableNames = $this->editablePermissions($role)->pluck('name')->all();

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($editableNames)],
        ], [
            'permissions.*.in' => 'Une des permissions choisies n\'existe pas pour ce rôle.',
        ]);

        $previousNames = $role->permissions()->pluck('name');
        $reservedNames = $previousNames->diff($editableNames)->all();
        $grantedNames = collect([...$validated['permissions'] ?? [], ...$reservedNames]);

        $role->syncPermissions($grantedNames->all());

        $this->recordPermissionChanges($role, $previousNames, $grantedNames);

        return to_route('cabinet.roles.show', $role)
            ->with('status', 'Les droits du rôle « '.Role::labelFor($role->name).' » ont été enregistrés.');
    }

    /**
     * Journal d'audit : droits ajoutés et retirés au rôle, en libellés lisibles (« Dossiers : Consulter »).
     *
     * @param  Collection<int, string>  $previousNames
     * @param  Collection<int, string>  $grantedNames
     */
    private function recordPermissionChanges(Role $role, Collection $previousNames, Collection $grantedNames): void
    {
        $labels = fn (Collection $names): ?string => $names->isEmpty() ? null : $names
            ->map(fn (string $name): string => (Permission::MODULE_LABELS[Str::after($name, '-')] ?? Str::after($name, '-'))
                .' : '.(Permission::ACTION_LABELS[Str::before($name, '-')] ?? Str::before($name, '-')))
            ->sort()
            ->join(', ');

        $changes = array_filter([
            'granted_permissions' => $labels($grantedNames->diff($previousNames)),
            'revoked_permissions' => $labels($previousNames->diff($grantedNames)),
        ]);

        if ($changes === []) {
            return;
        }

        activity($role->getTable())
            ->performedOn($role)
            ->event('updated')
            ->withProperties(['attributes' => $changes, 'label' => Role::labelFor($role->name)])
            ->log('updated');
    }

    /**
     * Permissions de l'espace du rôle, hors modules réservés.
     *
     * @return Collection<int, Permission>
     */
    private function editablePermissions(Role $role): Collection
    {
        return Permission::query()
            ->where('guard_name', $role->guard_name)
            ->get()
            ->reject(fn (Permission $permission): bool => $permission->isReserved())
            ->values();
    }

    /**
     * Rang d'une clé dans une liste de libellés (les clés inconnues en dernier).
     *
     * @param  array<string, string>  $labels
     */
    private function position(string $key, array $labels): int
    {
        $position = array_search($key, array_keys($labels), true);

        return $position === false ? PHP_INT_MAX : $position;
    }
}
