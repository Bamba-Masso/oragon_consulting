<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Models\ClientUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Rôles et permissions (administrateur seulement) : création, nom, suppression et réglage des droits de chaque rôle.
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

        // Rôles du cabinet dans leur ordre habituel, puis les rôles ajoutés, puis le rôle client.
        $roles = Role::query()
            ->withCount('permissions')
            ->get()
            ->sortBy(fn (Role $role): array => [$role->guard_name === ClientUser::GUARD ? 1 : 0, ...$role->displayOrder()])
            ->values();

        return view('cabinet.roles.index', [
            'roles' => $roles,
            'usersCountByRole' => $usersCountByRole,
        ]);
    }

    /**
     * Crée un rôle du cabinet sans aucun droit : l'administrateur les coche ensuite sur la page du rôle.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Role::class);

        $label = $request->validateWithBag('storeRole', $this->labelRules(), $this->labelMessages())['label'];

        $role = Role::create([
            'name' => Role::generateName($label),
            'label' => $label,
            'guard_name' => User::GUARD,
        ]);

        $this->recordRoleActivity($role, 'created', ['attributes' => ['name' => $label]]);

        return to_route('cabinet.roles.show', $role)
            ->with('status', "Le rôle « {$label} » a été créé. Cochez maintenant ses droits.");
    }

    /**
     * Change le nom affiché du rôle ; ses droits et ses utilisateurs ne changent pas.
     */
    public function rename(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('rename', $role);

        $label = $request->validateWithBag('renameRole', $this->labelRules($role), $this->labelMessages())['label'];
        $previousLabel = $role->displayLabel();

        if ($label !== $previousLabel) {
            $role->update(['label' => $label]);

            $this->recordRoleActivity($role, 'updated', ['attributes' => ['name' => $label], 'old' => ['name' => $previousLabel]]);
        }

        return to_route('cabinet.roles.index')
            ->with('status', "Le rôle « {$label} » a été enregistré.");
    }

    /**
     * Un rôle encore attribué ne se supprime pas : ses utilisateurs perdraient tous leurs droits.
     */
    public function destroy(Role $role): RedirectResponse
    {
        Gate::authorize('delete', $role);

        $label = $role->displayLabel();
        $usersCount = $this->usersCount($role);

        if ($usersCount > 0) {
            return to_route('cabinet.roles.index')->with('error',
                "Le rôle « {$label} » est attribué à {$usersCount} collaborateur(s) : donnez-leur un autre rôle avant de le supprimer.");
        }

        DB::transaction(function () use ($role): void {
            $this->recordRoleActivity($role, 'deleted');
            $role->delete();
        });

        return to_route('cabinet.roles.index')
            ->with('status', "Le rôle « {$label} » a été supprimé.");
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
            'usersCount' => $this->usersCount($role),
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
            ->with('status', "Les droits du rôle « {$role->displayLabel()} » ont été enregistrés.");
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

        $this->recordRoleActivity($role, 'updated', ['attributes' => $changes]);
    }

    /**
     * @param  array{attributes?: array<string, string>, old?: array<string, string>}  $properties
     */
    private function recordRoleActivity(Role $role, string $event, array $properties = []): void
    {
        activity($role->getTable())
            ->performedOn($role)
            ->event($event)
            ->withProperties([...$properties, 'label' => $role->displayLabel()])
            ->log($event);
    }

    private function usersCount(Role $role): int
    {
        return DB::table(config('permission.table_names.model_has_roles'))->where('role_id', $role->id)->count();
    }

    /**
     * Le nom doit se distinguer de ceux des autres rôles, sans tenir compte des majuscules ni des accents.
     *
     * @return array<string, list<mixed>>
     */
    private function labelRules(?Role $ignoredRole = null): array
    {
        $isUnique = function (string $attribute, mixed $value, Closure $fail) use ($ignoredRole): void {
            $normalize = fn (string $label): string => Str::lower(Str::ascii($label));

            $isTaken = Role::query()
                ->when($ignoredRole, fn ($query) => $query->whereKeyNot($ignoredRole->getKey()))
                ->get()
                ->contains(fn (Role $role): bool => $normalize($role->displayLabel()) === $normalize((string) $value));

            if ($isTaken) {
                $fail('Un rôle porte déjà ce nom.');
            }
        };

        return [
            'label' => ['bail', 'required', 'string', 'max:60', 'regex:/\pL/u', $isUnique],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function labelMessages(): array
    {
        return [
            'label.required' => 'Saisissez le nom du rôle.',
            'label.max' => 'Le nom ne doit pas dépasser :max caractères.',
            'label.regex' => 'Le nom du rôle doit contenir des lettres.',
        ];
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
