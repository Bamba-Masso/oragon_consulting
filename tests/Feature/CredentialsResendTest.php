<?php

namespace Tests\Feature;

use App\Mail\ClientAccessCredentials;
use App\Mail\StaffAccessCredentials;
use App\Models\ClientUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class CredentialsResendTest extends TestCase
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

    public function test_a_client_user_receives_a_new_temporary_password(): void
    {
        Mail::fake();
        $clientUser = ClientUser::factory()->withRole()->create(['password' => 'ancien-mot-de-passe']);

        $this->actingAs($this->administrator, 'cabinet')
            ->from(route('cabinet.client-users.index'))
            ->post(route('cabinet.client-users.credentials', $clientUser))
            ->assertRedirect(route('cabinet.client-users.index'))
            ->assertSessionHas('status');

        $temporaryPassword = null;
        Mail::assertSent(ClientAccessCredentials::class, function (ClientAccessCredentials $mail) use ($clientUser, &$temporaryPassword): bool {
            $temporaryPassword = $mail->temporaryPassword;

            return $mail->hasTo($clientUser->email) && $mail->isResent;
        });

        $clientUser->refresh();
        $this->assertTrue(Hash::check($temporaryPassword, $clientUser->password));
        $this->assertFalse(Hash::check('ancien-mot-de-passe', $clientUser->password));
    }

    public function test_a_collaborator_receives_a_new_temporary_password(): void
    {
        Mail::fake();
        $accountant = User::factory()->withRole('comptable')->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.users.credentials', $accountant))
            ->assertSessionHas('status');

        Mail::assertSent(StaffAccessCredentials::class, function (StaffAccessCredentials $mail) use ($accountant): bool {
            return $mail->hasTo($accountant->email)
                && $mail->isResent
                && $mail->hasSubject('Vos identifiants Oragon Consulting')
                && Hash::check($mail->temporaryPassword, $accountant->fresh()->password);
        });
    }

    public function test_the_password_is_kept_when_the_email_cannot_be_sent(): void
    {
        $clientUser = ClientUser::factory()->withRole()->create(['password' => 'ancien-mot-de-passe']);
        Mail::shouldReceive('to')->andThrow(new TransportException('Serveur de messagerie injoignable'));

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.client-users.credentials', $clientUser))
            ->assertSessionHas('error');

        $this->assertTrue(Hash::check('ancien-mot-de-passe', $clientUser->fresh()->password));
    }

    public function test_credentials_are_not_resent_to_an_inactive_account_nor_to_oneself(): void
    {
        Mail::fake();
        $inactiveClient = ClientUser::factory()->withRole()->inactive()->create();
        $inactiveCollaborator = User::factory()->withRole('comptable')->inactive()->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.client-users.credentials', $inactiveClient))
            ->assertForbidden();
        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.users.credentials', $inactiveCollaborator))
            ->assertForbidden();
        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.users.credentials', $this->administrator))
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_only_collaborators_allowed_to_update_the_account_can_resend_its_credentials(): void
    {
        Mail::fake();
        $accountant = User::factory()->withRole('comptable')->create();
        $direction = User::factory()->withRole('direction')->create();

        $this->actingAs($accountant, 'cabinet')
            ->post(route('cabinet.client-users.credentials', ClientUser::factory()->withRole()->create()))
            ->assertForbidden();
        $this->actingAs($direction, 'cabinet')
            ->post(route('cabinet.users.credentials', User::factory()->withRole('administrateur')->create()))
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_the_lists_show_the_button_for_active_accounts_only(): void
    {
        $activeClient = ClientUser::factory()->withRole()->create();
        $inactiveClient = ClientUser::factory()->withRole()->inactive()->create();
        $collaborator = User::factory()->withRole('comptable')->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.client-users.index'))
            ->assertOk()
            ->assertSee(route('cabinet.client-users.credentials', $activeClient))
            ->assertDontSee(route('cabinet.client-users.credentials', $inactiveClient));

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.users.index'))
            ->assertOk()
            ->assertSee(route('cabinet.users.credentials', $collaborator))
            ->assertDontSee(route('cabinet.users.credentials', $this->administrator));
    }
}
