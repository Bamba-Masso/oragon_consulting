<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractRenewalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_a_fixed_term_contract_is_extended_without_changing_its_code_and_kept_in_the_history(): void
    {
        $administrator = User::factory()->withRole('administrateur')->create();
        $contract = Contract::factory()->fixedTerm()->create(['expiry_alert_days' => 30]);
        $organization = $contract->organization;
        $previousEndsOn = $contract->ends_on;
        $newEndsOn = $previousEndsOn->copy()->addYear();

        $this->actingAs($administrator, 'cabinet')
            ->post(route('cabinet.organizations.contract.renewals.store', $organization), [
                'type' => Contract::FIXED_TERM,
                'ends_on' => $newEndsOn->toDateString(),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.organizations.show', $organization))
            ->assertSessionHas('status');

        $number = $contract->number;
        $contract->refresh();
        $this->assertSame($number, $contract->number);
        $this->assertTrue($contract->ends_on->isSameDay($newEndsOn));
        $this->assertNull($contract->expiry_alert_days);

        $renewal = $contract->renewals()->sole();
        $this->assertTrue($renewal->previous_ends_on->isSameDay($previousEndsOn));
        $this->assertSame($administrator->id, $renewal->renewed_by);

        $this->actingAs($administrator, 'cabinet')
            ->get(route('cabinet.organizations.show', $organization))
            ->assertSee('Renouvellements')
            ->assertSee($renewal->summary());
    }

    public function test_a_fixed_term_contract_becomes_open_ended_and_an_expired_one_reopens_the_client_space(): void
    {
        $administrator = User::factory()->withRole('administrateur')->create();
        $contract = Contract::factory()->expired()->create();
        $this->assertTrue($contract->isClosed());

        $this->actingAs($administrator, 'cabinet')
            ->post(route('cabinet.organizations.contract.renewals.store', $contract->organization), [
                'type' => Contract::OPEN_ENDED,
                'ends_on' => today()->addMonth()->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        $contract->refresh();
        $this->assertSame(Contract::OPEN_ENDED, $contract->type);
        $this->assertNull($contract->ends_on);
        $this->assertFalse($contract->isClosed());
    }

    public function test_a_consulting_contract_is_extended_like_a_fixed_term_one(): void
    {
        $administrator = User::factory()->withRole('administrateur')->create();
        $contract = Contract::factory()->consulting()->create();
        $newEndsOn = $contract->ends_on->copy()->addMonths(6);

        $this->actingAs($administrator, 'cabinet')
            ->get(route('cabinet.organizations.show', $contract->organization))
            ->assertSee('id="renew-contract-modal"', false);

        $this->actingAs($administrator, 'cabinet')
            ->post(route('cabinet.organizations.contract.renewals.store', $contract->organization), [
                'type' => Contract::CONSULTING,
                'ends_on' => $newEndsOn->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        $contract->refresh();
        $this->assertSame(Contract::CONSULTING, $contract->type);
        $this->assertTrue($contract->ends_on->isSameDay($newEndsOn));
        $this->assertSame(
            "Consultance jusqu'au {$contract->renewals()->sole()->previous_ends_on->format('d/m/Y')} → Consultance jusqu'au {$newEndsOn->format('d/m/Y')}",
            $contract->renewals()->sole()->summary(),
        );
    }

    public function test_a_fixed_term_contract_becomes_a_consulting_one_without_end_date(): void
    {
        $administrator = User::factory()->withRole('administrateur')->create();
        $contract = Contract::factory()->fixedTerm()->create();

        $this->actingAs($administrator, 'cabinet')
            ->post(route('cabinet.organizations.contract.renewals.store', $contract->organization), ['type' => Contract::FIXED_TERM])
            ->assertSessionHasErrorsIn('renewContract', ['ends_on' => 'Saisissez la nouvelle date de fin du CDD.']);

        $this->actingAs($administrator, 'cabinet')
            ->post(route('cabinet.organizations.contract.renewals.store', $contract->organization), ['type' => Contract::CONSULTING])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', "Le contrat {$contract->number} est passé en consultance sans date de fin.");

        $contract->refresh();
        $this->assertSame(Contract::CONSULTING, $contract->type);
        $this->assertNull($contract->ends_on);
        $this->assertFalse($contract->isClosed());

        $this->actingAs($administrator, 'cabinet')
            ->get(route('cabinet.organizations.show', $contract->organization))
            ->assertOk()
            ->assertSee('sans date de fin.');
    }

    public function test_the_new_end_date_must_be_after_the_current_one(): void
    {
        $administrator = User::factory()->withRole('administrateur')->create();
        $contract = Contract::factory()->fixedTerm()->create();

        $this->actingAs($administrator, 'cabinet')
            ->post(route('cabinet.organizations.contract.renewals.store', $contract->organization), [
                'type' => Contract::FIXED_TERM,
                'ends_on' => $contract->ends_on->toDateString(),
            ])
            ->assertSessionHasErrorsIn('renewContract', 'ends_on');

        $this->assertSame(0, $contract->renewals()->count());
    }

    public function test_an_open_ended_or_terminated_contract_is_not_renewed(): void
    {
        $administrator = User::factory()->withRole('administrateur')->create();
        $openEnded = Contract::factory()->create();
        $terminated = Contract::factory()->fixedTerm()->terminated()->create();

        foreach ([$openEnded, $terminated] as $contract) {
            $this->actingAs($administrator, 'cabinet')
                ->get(route('cabinet.organizations.show', $contract->organization))
                ->assertDontSee('id="renew-contract-modal"', false);

            $this->actingAs($administrator, 'cabinet')
                ->post(route('cabinet.organizations.contract.renewals.store', $contract->organization), [
                    'type' => Contract::FIXED_TERM,
                    'ends_on' => today()->addYears(2)->toDateString(),
                ])
                ->assertSessionHas('error');

            $this->assertSame(0, $contract->renewals()->count());
        }
    }

    public function test_a_collaborator_who_cannot_update_the_organization_cannot_renew(): void
    {
        $accountant = User::factory()->withRole('comptable')->create();
        $contract = Contract::factory()->fixedTerm()->for(Organization::factory())->create();

        $this->actingAs($accountant, 'cabinet')
            ->post(route('cabinet.organizations.contract.renewals.store', $contract->organization), [
                'type' => Contract::OPEN_ENDED,
            ])
            ->assertForbidden();

        $this->assertSame(Contract::FIXED_TERM, $contract->refresh()->type);
    }
}
