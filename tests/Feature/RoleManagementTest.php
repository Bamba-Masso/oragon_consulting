<?php

namespace Tests\Feature;

use App\Models\ClientUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();

        $this->administrator = User::factory()->withRole('administrateur')->create();
    }

    public function test_the_administrator_lists_the_roles_of_both_spaces(): void
    {
        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.roles.index'))
            ->assertOk()
            ->assertSee('Comptable')
            ->assertSee('Responsable de dossier')
            ->assertSee('Portail client')
            ->assertSee(route('cabinet.roles.show', $this->role('comptable')));
    }

    public function test_only_the_administrator_reaches_the_roles_even_with_the_permission(): void
    {
        $direction = User::factory()->withRole('direction')->create();
        $this->role('direction')->givePermissionTo('view-roles', 'update-roles');
        $comptable = $this->role('comptable');

        $this->actingAs($direction, 'cabinet')->get(route('cabinet.roles.index'))->assertForbidden();
        $this->actingAs($direction, 'cabinet')->get(route('cabinet.roles.show', $comptable))->assertForbidden();
        $this->actingAs($direction, 'cabinet')
            ->put(route('cabinet.roles.update', $comptable), ['permissions' => ['view-folders']])
            ->assertForbidden();
        $this->actingAs($direction, 'cabinet')
            ->get(route('cabinet.dashboard'))
            ->assertDontSee(route('cabinet.roles.index'));

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.dashboard'))
            ->assertSee(route('cabinet.roles.index'));
    }

    public function test_the_administrator_changes_the_permissions_of_a_role_for_all_its_users(): void
    {
        $accountant = User::factory()->withRole('comptable')->create();
        $this->assertFalse($accountant->can('publish-documents'));

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.roles.update', $this->role('comptable')), [
                'permissions' => ['view-folders', 'view-documents', 'publish-documents'],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.roles.show', $this->role('comptable')))
            ->assertSessionHas('status');

        $accountant = $accountant->fresh();
        $this->assertTrue($accountant->can('publish-documents'));
        $this->assertFalse($accountant->can('view-tasks'));
        $this->assertEqualsCanonicalizing(
            ['view-folders', 'view-documents', 'publish-documents'],
            $this->role('comptable')->permissions()->pluck('name')->all(),
        );
    }

    public function test_a_role_only_receives_permissions_of_its_space_and_never_the_roles_management(): void
    {
        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.roles.update', $this->role('client', ClientUser::GUARD)), ['permissions' => ['view-portal', 'assign-folders']])
            ->assertSessionHasErrors('permissions.1');

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.roles.update', $this->role('comptable')), ['permissions' => ['update-roles']])
            ->assertSessionHasErrors('permissions.0');

        $this->assertFalse($this->role('comptable')->hasPermissionTo('update-roles'));
    }

    public function test_the_administrator_role_is_locked(): void
    {
        $administratorRole = $this->role('administrateur');
        $permissionsCount = $administratorRole->permissions()->count();

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.roles.show', $administratorRole))
            ->assertOk()
            ->assertSee('Les droits du rôle Administrateur sont verrouillés')
            ->assertDontSee('Enregistrer les droits');

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.roles.update', $administratorRole), ['permissions' => []])
            ->assertForbidden();

        $this->assertSame($permissionsCount, $administratorRole->permissions()->count());
    }

    public function test_unchecking_everything_removes_all_the_rights_of_the_role(): void
    {
        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.roles.update', $this->role('auditeur')), [])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $this->role('auditeur')->permissions()->count());
    }

    public function test_the_administrator_creates_a_role_then_grants_its_rights_and_assigns_it(): void
    {
        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.roles.index'))
            ->assertOk()
            ->assertSee('id="create-role-modal"', false);

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.roles.store'), ['label' => 'Assistant comptable'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.roles.show', $this->role('assistant-comptable')));

        $role = $this->role('assistant-comptable');
        $this->assertSame('Assistant comptable', $role->displayLabel());
        $this->assertSame(0, $role->permissions()->count());

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.roles.update', $role), ['permissions' => ['view-folders']])
            ->assertSessionHasNoErrors();

        $collaborator = User::factory()->withRole('comptable')->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.users.update', $collaborator), [
                'first_name' => $collaborator->first_name,
                'last_name' => $collaborator->last_name,
                'email' => $collaborator->email,
                'role' => 'assistant-comptable',
            ])
            ->assertSessionHasNoErrors();

        $collaborator = $collaborator->fresh();
        $this->assertSame('Assistant comptable', $collaborator->role_label);
        $this->assertTrue($collaborator->can('view-folders'));
        $this->assertFalse($collaborator->can('view-tasks'));

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.users.index', ['role' => 'assistant-comptable']))
            ->assertOk()
            ->assertSee($collaborator->email);

        $this->actingAs($collaborator, 'cabinet')
            ->get(route('cabinet.profile'))
            ->assertOk()
            ->assertSee('Assistant comptable');
    }

    public function test_two_roles_cannot_have_the_same_name(): void
    {
        foreach (['comptable', 'DIRECTION', 'secretaire', 'Client'] as $takenLabel) {
            $this->actingAs($this->administrator, 'cabinet')
                ->post(route('cabinet.roles.store'), ['label' => $takenLabel])
                ->assertSessionHasErrorsIn('storeRole', ['label' => 'Un rôle porte déjà ce nom.']);
        }

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.roles.store'), ['label' => '123'])
            ->assertSessionHasErrorsIn('storeRole', ['label' => 'Le nom du rôle doit contenir des lettres.']);

        $this->actingAs($this->administrator, 'cabinet')
            ->patch(route('cabinet.roles.rename', $this->role('comptable')), ['label' => 'Fiscaliste'])
            ->assertSessionHasErrorsIn('renameRole', ['label' => 'Un rôle porte déjà ce nom.']);
    }

    public function test_renaming_a_role_keeps_its_rights_and_its_users(): void
    {
        $accountant = User::factory()->withRole('comptable')->create();
        $permissionsCount = $this->role('comptable')->permissions()->count();

        $this->actingAs($this->administrator, 'cabinet')
            ->patch(route('cabinet.roles.rename', $this->role('comptable')), ['label' => 'Comptable senior'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.roles.index'));

        $this->assertSame($permissionsCount, $this->role('comptable')->permissions()->count());
        $this->assertSame('Comptable senior', $accountant->fresh()->role_label);

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.audit.index', ['module' => 'roles']))
            ->assertOk()
            ->assertSee('Comptable senior');
    }

    public function test_a_role_is_deleted_only_when_no_collaborator_has_it(): void
    {
        $fiscalist = User::factory()->withRole('fiscaliste')->create();
        $role = $this->role('fiscaliste');

        $this->actingAs($this->administrator, 'cabinet')
            ->delete(route('cabinet.roles.destroy', $role))
            ->assertRedirect(route('cabinet.roles.index'))
            ->assertSessionHas('error');
        $this->assertModelExists($role);

        $fiscalist->syncRoles(['comptable']);

        $this->actingAs($this->administrator, 'cabinet')
            ->delete(route('cabinet.roles.destroy', $role))
            ->assertRedirect(route('cabinet.roles.index'))
            ->assertSessionHas('status');
        $this->assertModelMissing($role);
        $this->assertArrayNotHasKey('fiscaliste', Role::cabinetLabels());
    }

    public function test_the_administrator_and_client_roles_are_neither_renamed_nor_deleted(): void
    {
        foreach ([$this->role('administrateur'), $this->role('client', ClientUser::GUARD)] as $role) {
            $this->actingAs($this->administrator, 'cabinet')
                ->patch(route('cabinet.roles.rename', $role), ['label' => 'Autre nom'])
                ->assertForbidden();
            $this->actingAs($this->administrator, 'cabinet')
                ->delete(route('cabinet.roles.destroy', $role))
                ->assertForbidden();

            $this->assertModelExists($role);
        }
    }

    public function test_only_the_administrator_creates_renames_and_deletes_roles(): void
    {
        $direction = User::factory()->withRole('direction')->create();
        $this->role('direction')->givePermissionTo('create-roles', 'update-roles', 'delete-roles');
        $role = $this->role('fiscaliste');

        $this->actingAs($direction, 'cabinet')->post(route('cabinet.roles.store'), ['label' => 'Stagiaire'])->assertForbidden();
        $this->actingAs($direction, 'cabinet')->patch(route('cabinet.roles.rename', $role), ['label' => 'Stagiaire'])->assertForbidden();
        $this->actingAs($direction, 'cabinet')->delete(route('cabinet.roles.destroy', $role))->assertForbidden();

        $this->assertNotContains('Stagiaire', Role::cabinetLabels());
        $this->assertModelExists($role);
    }

    private function role(string $name, string $guard = User::GUARD): Role
    {
        return Role::findByName($name, $guard);
    }
}
