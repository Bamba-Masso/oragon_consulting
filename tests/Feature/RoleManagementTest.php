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

    private function role(string $name, string $guard = User::GUARD): Role
    {
        return Role::findByName($name, $guard);
    }
}
