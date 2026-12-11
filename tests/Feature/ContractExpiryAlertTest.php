<?php

namespace Tests\Feature;

use App\Mail\ContractExpiring;
use App\Models\ClientUser;
use App\Models\Contract;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContractExpiryAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Mail::fake();
    }

    private function fixedTermEndingIn(int $days): Contract
    {
        return Contract::factory()
            ->fixedTerm()
            ->for(Organization::factory()->state(['email' => 'contact@entreprise.ci']))
            ->create(['ends_on' => today()->addDays($days)]);
    }

    public function test_the_first_alert_reaches_every_cabinet_member_the_client_users_and_the_company_email(): void
    {
        $contract = $this->fixedTermEndingIn(30);
        $clientUser = ClientUser::factory()->withRole()->for($contract->organization)->create();
        $inactiveMember = User::factory()->withRole('comptable')->create(['is_active' => false]);

        $this->artisan('contracts:expiry-alerts')->assertSuccessful();

        User::query()->where('is_active', true)->get()->each(
            fn (User $member) => $this->assertStringContainsString($contract->number, $member->notifications()->sole()->data['message'])
        );
        $this->assertCount(0, $inactiveMember->notifications);
        $this->assertCount(1, $clientUser->notifications);
        Mail::assertSent(ContractExpiring::class, fn (ContractExpiring $mail): bool => $mail->hasTo('contact@entreprise.ci'));
        $this->assertSame(30, $contract->refresh()->expiry_alert_days);
    }

    public function test_each_alert_is_sent_once_and_the_client_only_receives_the_first(): void
    {
        $contract = $this->fixedTermEndingIn(30);
        $clientUser = ClientUser::factory()->withRole()->for($contract->organization)->create();
        $member = User::factory()->withRole('comptable')->create();

        $this->artisan('contracts:expiry-alerts');
        $this->artisan('contracts:expiry-alerts');
        $this->assertCount(1, $member->notifications()->get());

        $this->travelTo(today()->addDays(23));
        $this->artisan('contracts:expiry-alerts');
        $this->assertCount(2, $member->notifications()->get());
        $this->assertSame(7, $contract->refresh()->expiry_alert_days);

        $this->travelTo(today()->addDays(7));
        $this->artisan('contracts:expiry-alerts');
        $this->assertCount(3, $member->notifications()->get());
        $this->assertStringContainsString('aujourd\'hui', $member->notifications()->latest()->first()->data['message']);

        $this->assertCount(1, $clientUser->notifications()->get());
        Mail::assertSentCount(1);
    }

    public function test_a_missed_day_is_caught_up_with_the_closest_alert(): void
    {
        $contract = $this->fixedTermEndingIn(5);

        $this->artisan('contracts:expiry-alerts');

        $this->assertSame(7, $contract->refresh()->expiry_alert_days);
        Mail::assertSentCount(1);
    }

    public function test_a_consulting_contract_raises_the_same_alerts(): void
    {
        $contract = Contract::factory()
            ->consulting()
            ->for(Organization::factory()->state(['email' => 'contact@entreprise.ci']))
            ->create(['ends_on' => today()->addDays(7)]);
        $member = User::factory()->withRole('comptable')->create();

        $this->artisan('contracts:expiry-alerts');

        $this->assertStringContainsString("{$contract->number} (Consultance)", $member->notifications()->sole()->data['message']);
        Mail::assertSent(ContractExpiring::class, fn (ContractExpiring $mail): bool => $mail->hasTo('contact@entreprise.ci'));
        $this->assertSame(7, $contract->refresh()->expiry_alert_days);
    }

    public function test_open_ended_terminated_and_distant_contracts_raise_no_alert(): void
    {
        Contract::factory()->create();
        Contract::factory()->fixedTerm()->terminated()->create(['ends_on' => today()->addDays(7)]);
        $this->fixedTermEndingIn(31);
        $member = User::factory()->withRole('comptable')->create();

        $this->artisan('contracts:expiry-alerts');

        $this->assertCount(0, $member->notifications);
        Mail::assertNothingSent();
    }

    public function test_changing_the_end_date_restarts_the_alerts(): void
    {
        $contract = $this->fixedTermEndingIn(7);
        $this->artisan('contracts:expiry-alerts');
        $this->assertSame(7, $contract->refresh()->expiry_alert_days);

        $contract->ends_on = today()->addDays(20);
        $contract->save();

        $this->assertNull($contract->refresh()->expiry_alert_days);
    }
}
