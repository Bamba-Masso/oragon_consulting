<?php

namespace Tests\Feature;

use App\Models\ClientUser;
use App\Models\Folder;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_an_update_records_only_the_changed_fields_and_its_author_and_appears_in_the_journal(): void
    {
        $manager = User::factory()->withRole('manager')->create(['first_name' => 'Awa', 'last_name' => 'Koné']);
        $organization = Organization::factory()->create(['name' => 'Alpha Négoce', 'city' => 'Abidjan']);

        $this->actingAs($manager, 'cabinet');
        $organization->update(['city' => 'Bouaké']);

        $activity = Activity::query()->where('log_name', 'organizations')->where('event', 'updated')->sole();
        $this->assertTrue($activity->causer->is($manager));
        $this->assertSame(['city' => 'Bouaké'], $activity->properties['attributes']);
        $this->assertSame(['city' => 'Abidjan'], $activity->properties['old']);
        $this->assertSame('Alpha Négoce', $activity->properties['label']);

        $this->actingAs(User::factory()->withRole('auditeur')->create(), 'cabinet')
            ->get(route('cabinet.audit.index'))
            ->assertOk()
            ->assertSeeInOrder(['Awa Koné', 'Organisations', 'Modification', 'Alpha Négoce', 'Ville', 'Abidjan', 'Bouaké']);
    }

    public function test_an_action_in_the_client_space_is_credited_to_the_client_user(): void
    {
        $clientUser = ClientUser::factory()->withRole()->create();

        $this->actingAs($clientUser, 'client');
        $clientUser->update(['phone' => '0700000000']);

        $activity = Activity::query()->where('log_name', 'client_users')->where('event', 'updated')->sole();
        $this->assertTrue($activity->causer->is($clientUser));
    }

    public function test_passwords_and_technical_fields_are_never_recorded(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'cabinet');
        $user->update(['password' => 'un-nouveau-mot-de-passe']);
        $user->forceFill(['last_login_at' => now()])->save();

        $this->assertSame(0, Activity::query()->where('event', 'updated')->count());
        $this->assertStringNotContainsString('password', Activity::query()->pluck('properties')->toJson());
    }

    public function test_logins_logouts_and_failed_attempts_are_recorded_without_the_password(): void
    {
        $user = User::factory()->create();

        $this->post(route('cabinet.login.store'), ['login' => $user->email, 'password' => 'mauvais-secret']);
        $this->post(route('cabinet.login.store'), ['login' => $user->email, 'password' => 'password']);
        $this->post(route('cabinet.logout'));

        $this->assertSame(['failed_login', 'login', 'logout'], Activity::query()->where('log_name', 'auth')->orderBy('id')->pluck('event')->all());

        $failedAttempt = Activity::query()->where('event', 'failed_login')->sole();
        $this->assertNull($failedAttempt->causer_id);
        $this->assertSame($user->email, $failedAttempt->properties['login']);
        $this->assertStringNotContainsString('mauvais-secret', $failedAttempt->properties->toJson());
        $this->assertTrue(Activity::query()->where('event', 'login')->sole()->causer->is($user));
    }

    public function test_role_permission_changes_and_folder_team_changes_are_recorded_in_words(): void
    {
        $administrator = User::factory()->withRole('administrateur')->create();
        $comptable = Role::query()->where('name', 'comptable')->where('guard_name', User::GUARD)->firstOrFail();
        $previousPermissions = $comptable->permissions()->pluck('name')->all();

        $this->actingAs($administrator, 'cabinet')
            ->put(route('cabinet.roles.update', $comptable), ['permissions' => [...$previousPermissions, 'publish-documents']])
            ->assertSessionHasNoErrors();

        $roleActivity = Activity::query()->where('log_name', 'roles')->sole();
        $this->assertSame(['granted_permissions' => 'Documents : Envoyer au client'], $roleActivity->properties['attributes']);
        $this->assertTrue($roleActivity->causer->is($administrator));

        $manager = User::factory()->withRole('manager')->create(['first_name' => 'Awa', 'last_name' => 'Koné']);
        $accountant = User::factory()->withRole('comptable')->create(['first_name' => 'Yao', 'last_name' => 'Bamba']);
        $folder = Folder::factory()->managedBy($manager)->create();

        $this->actingAs($manager, 'cabinet')
            ->post(route('cabinet.folders.members.store', $folder), ['user_id' => $accountant->id])
            ->assertSessionHasNoErrors();

        $teamActivity = Activity::query()->where('log_name', 'folders')->where('event', 'updated')->latest('id')->first();
        $this->assertSame(['team' => 'Awa Koné'], $teamActivity->properties['old']);
        $this->assertSame(['team' => 'Yao Bamba, Awa Koné'], $teamActivity->properties['attributes']);
    }

    public function test_the_journal_is_filtered_by_module_and_action(): void
    {
        $manager = User::factory()->withRole('manager')->create();
        $this->actingAs($manager, 'cabinet');
        Organization::factory()->create(['name' => 'Alpha Négoce']);
        Folder::factory()->create(['title' => 'Bilan annuel']);

        $auditor = User::factory()->withRole('auditeur')->create();

        $this->actingAs($auditor, 'cabinet')
            ->get(route('cabinet.audit.index', ['module' => 'organizations', 'event' => 'created']))
            ->assertOk()
            ->assertSee('Alpha Négoce')
            ->assertDontSee('Bilan annuel');
    }

    public function test_entries_older_than_sixty_days_are_cleaned(): void
    {
        $this->travelTo(now()->subDays(61));
        Organization::factory()->create(['name' => 'Ancienne']);
        $this->travelBack();
        Organization::factory()->create(['name' => 'Récente']);

        $this->artisan('activitylog:clean')->assertSuccessful();

        $this->assertSame(['Récente'], Activity::query()->where('log_name', 'organizations')->get()->map(fn (Activity $activity) => $activity->properties['label'])->all());
    }

    public function test_only_collaborators_allowed_to_view_the_audit_reach_the_page_and_its_menu_entry(): void
    {
        $accountant = User::factory()->withRole('comptable')->create();

        $this->actingAs($accountant, 'cabinet')
            ->get(route('cabinet.audit.index'))
            ->assertForbidden();

        $this->actingAs($accountant, 'cabinet')
            ->get(route('cabinet.dashboard'))
            ->assertDontSee(route('cabinet.audit.index'));

        $this->actingAs(User::factory()->withRole('auditeur')->create(), 'cabinet')
            ->get(route('cabinet.dashboard'))
            ->assertSee(route('cabinet.audit.index'));
    }
}
