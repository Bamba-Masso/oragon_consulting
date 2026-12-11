<?php

namespace Tests\Feature;

use App\Models\ClientUser;
use App\Models\Contract;
use App\Models\ContractService;
use App\Models\Organization;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContractTest extends TestCase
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

    public function test_creating_an_organization_creates_its_contract_with_the_chosen_services(): void
    {
        Contract::factory()->create(['number' => 'OC-'.now()->year.'-0007']);
        $accounting = Service::factory()->create(['name' => 'Comptabilité']);
        $taxation = Service::factory()->create(['name' => 'Fiscalité']);
        Service::factory()->create(['name' => 'Audit']);

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.store'), [
                ...$this->organizationData(),
                'tax_regime' => 'RSI',
                'teledeclarant_number' => 'NTD-123456',
                'activity_started_on' => '2024-03-01',
                'contract_type' => 'cdd',
                'contract_starts_on' => '2026-01-01',
                'contract_ends_on' => '2026-12-31',
                'services' => [$accounting->id, $taxation->id],
            ])
            ->assertSessionHasNoErrors();

        $organization = $this->createdOrganization();
        $contract = $organization->contract;

        $this->assertSame('RSI', $organization->tax_regime);
        $this->assertSame('NTD-123456', $organization->teledeclarant_number);
        $this->assertSame('OC-'.now()->year.'-0008', $contract->number);
        $this->assertSame(Contract::FIXED_TERM, $contract->type);
        $this->assertSame('2026-12-31', $contract->ends_on->toDateString());
        $this->assertSame($this->administrator->id, $contract->created_by);
        $this->assertEqualsCanonicalizing(
            [$accounting->id, $taxation->id],
            $contract->contractServices()->pluck('service_id')->all(),
        );

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.organizations.show', $organization))
            ->assertOk()
            ->assertSee($contract->number)
            ->assertSee('Comptabilité')
            ->assertSee('Fiscalité')
            ->assertSee('NTD-123456')
            ->assertSee('0 / 3');
    }

    public function test_a_fixed_term_contract_needs_its_end_date_and_an_open_ended_one_has_none(): void
    {
        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.store'), [...$this->organizationData(), 'contract_type' => 'cdd'])
            ->assertSessionHasErrors(['contract_ends_on' => 'Saisissez la date de fin du CDD.']);

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.store'), [...$this->organizationData(), 'contract_ends_on' => '2020-01-01'])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->createdOrganization()->contract->ends_on);
    }

    public function test_a_consulting_contract_may_have_no_end_date(): void
    {
        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.store'), [...$this->organizationData(), 'contract_type' => Contract::CONSULTING])
            ->assertSessionHasNoErrors();

        $contract = $this->createdOrganization()->contract;
        $this->assertSame(Contract::CONSULTING, $contract->type);
        $this->assertNull($contract->ends_on);
        $this->assertNull($contract->daysUntilEnd());
        $this->assertTrue($contract->canBeRenewed());

        $this->travelTo(today()->addYears(2));
        $this->assertFalse($contract->refresh()->isClosed());
    }

    public function test_a_consulting_contract_with_an_end_date_closes_the_client_space_once_ended(): void
    {
        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.store'), [
                ...$this->organizationData(),
                'contract_type' => Contract::CONSULTING,
                'contract_ends_on' => today()->addMonth()->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        $contract = $this->createdOrganization()->contract;
        $this->assertSame(Contract::CONSULTING, $contract->type);
        $this->assertTrue($contract->ends_on->isSameDay(today()->addMonth()));
        $this->assertFalse($contract->isClosed());

        $this->travelTo(today()->addMonth()->addDay());
        $this->assertTrue($contract->refresh()->isClosed());
    }

    public function test_updating_the_organization_updates_its_contract_without_changing_its_code(): void
    {
        $contract = Contract::factory()->create();
        $number = $contract->number;

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.organizations.update', $contract->organization), [
                ...$this->organizationData(),
                'contract_type' => 'cdd',
                'contract_starts_on' => '2026-01-01',
                'contract_ends_on' => '2027-06-30',
                'contract_terminated_on' => '2026-11-30',
            ])
            ->assertSessionHasNoErrors();

        $contract->refresh();
        $this->assertSame($number, $contract->number);
        $this->assertSame(Contract::FIXED_TERM, $contract->type);
        $this->assertSame('2027-06-30', $contract->ends_on->toDateString());
        $this->assertSame('2026-11-30', $contract->terminated_on->toDateString());
        $this->assertTrue($contract->isClosed());
    }

    public function test_a_service_is_added_to_the_contract_then_stopped_and_kept_in_the_history(): void
    {
        $contract = Contract::factory()->create(['starts_on' => '2026-01-01']);
        $organization = $contract->organization;
        $service = Service::factory()->create(['name' => 'Fiscalité']);

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.contract-services.store', $organization), ['service_id' => $service->id, 'starts_on' => '2026-03-01'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.organizations.show', $organization));

        $contractService = $contract->contractServices()->sole();
        $this->assertSame('2026-03-01', $contractService->starts_on->toDateString());
        $this->assertTrue($contractService->isActive());

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.contract-services.store', $organization), ['service_id' => $service->id, 'starts_on' => '2026-04-01'])
            ->assertSessionHasErrorsIn('addContractService', ['service_id' => 'Ce service est déjà en cours sur le contrat.']);

        $this->actingAs($this->administrator, 'cabinet')
            ->patch(route('cabinet.organizations.contract-services.end', [$organization, $contractService]))
            ->assertRedirect(route('cabinet.organizations.show', $organization));

        $this->assertSame(today()->toDateString(), $contractService->refresh()->ends_on->toDateString());

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.contract-services.store', $organization), ['service_id' => $service->id, 'starts_on' => today()->toDateString()])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $contract->contractServices()->count());
    }

    public function test_a_service_cannot_start_before_the_contract_nor_be_stopped_from_another_organization(): void
    {
        $contract = Contract::factory()->create(['starts_on' => '2026-01-01']);
        $service = Service::factory()->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.organizations.contract-services.store', $contract->organization), ['service_id' => $service->id, 'starts_on' => '2025-12-31'])
            ->assertSessionHasErrorsIn('addContractService', ['starts_on']);

        $otherContractService = ContractService::factory()->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->patch(route('cabinet.organizations.contract-services.end', [$contract->organization, $otherContractService]))
            ->assertNotFound();
        $this->assertTrue($otherContractService->refresh()->isActive());

        $this->actingAs(User::factory()->withRole('secretaire')->create(), 'cabinet')
            ->post(route('cabinet.organizations.contract-services.store', $contract->organization), ['service_id' => $service->id, 'starts_on' => '2026-02-01'])
            ->assertForbidden();
    }

    public function test_a_client_cannot_log_in_once_the_fixed_term_contract_has_ended(): void
    {
        $contract = Contract::factory()->fixedTerm()->create(['ends_on' => today()]);
        $clientUser = ClientUser::factory()->for($contract->organization)->create();

        $this->post(route('client.login.store'), ['login' => $clientUser->email, 'password' => 'password'])
            ->assertRedirect(route('client.dashboard'));
        $this->post(route('client.logout'));

        $contract->update(['ends_on' => today()->subDay()]);

        $this->post(route('client.login.store'), ['login' => $clientUser->email, 'password' => 'password'])
            ->assertSessionHasErrors(['login' => Contract::ENDED_MESSAGE]);
        $this->assertGuest('client');

        $this->post(route('client.login.store'), ['login' => $clientUser->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['login' => 'Identifiant ou mot de passe incorrect.']);
    }

    public function test_a_logged_in_client_is_logged_out_when_the_contract_is_terminated(): void
    {
        $contract = Contract::factory()->terminated()->create();
        $clientUser = ClientUser::factory()->for($contract->organization)->create();

        $this->actingAs($clientUser, 'client')
            ->get(route('client.dashboard'))
            ->assertRedirect(route('client.login'))
            ->assertSessionHasErrors(['login' => Contract::ENDED_MESSAGE]);

        $this->assertGuest('client');
    }

    public function test_an_open_ended_contract_keeps_the_client_space_open(): void
    {
        $contract = Contract::factory()->create(['starts_on' => today()->subYears(5)]);
        $clientUser = ClientUser::factory()->withRole()->for($contract->organization)->create();

        $this->actingAs($clientUser, 'client')
            ->get(route('client.dashboard'))
            ->assertOk();
    }

    public function test_no_client_account_can_be_added_or_reactivated_beyond_the_limit(): void
    {
        Mail::fake();
        $organization = Organization::factory()->create(['max_client_users' => 2]);
        ClientUser::factory()->for($organization)->create();
        $inactiveClientUser = ClientUser::factory()->inactive()->for($organization)->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.client-users.store'), $this->clientUserData($organization, 'premier@client.ci'))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.client-users.store'), $this->clientUserData($organization, 'second@client.ci'))
            ->assertSessionHasErrors(['organization_id' => ClientUser::limitReachedMessage($organization)]);
        $this->assertDatabaseMissing('client_users', ['email' => 'second@client.ci']);

        $this->actingAs($this->administrator, 'cabinet')
            ->patch(route('cabinet.client-users.activation', $inactiveClientUser))
            ->assertSessionHas('error', ClientUser::limitReachedMessage($organization));
        $this->assertFalse($inactiveClientUser->refresh()->is_active);
    }

    public function test_the_limit_cannot_go_below_the_number_of_active_accounts(): void
    {
        $organization = Organization::factory()->create(['max_client_users' => 3]);
        ClientUser::factory()->count(2)->for($organization)->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.organizations.update', $organization), [...$this->organizationData(), 'max_client_users' => '1'])
            ->assertSessionHasErrors(['max_client_users' => "L'organisation a déjà 2 comptes actifs : désactivez-en avant de réduire la limite."]);

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.organizations.update', $organization), [...$this->organizationData(), 'max_client_users' => '2'])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $organization->refresh()->max_client_users);
    }

    private function createdOrganization(): Organization
    {
        return Organization::where('registration_number', 'CI-ABJ-2026-B-99999')->sole();
    }

    /**
     * @return array<string, string>
     */
    private function organizationData(): array
    {
        return [
            'name' => 'Société Contrat',
            'legal_form' => 'SARL',
            'registration_number' => 'CI-ABJ-2026-B-99999',
            'tax_number' => '2699999Z',
            'email' => 'contact@societe-contrat.ci',
            'phone' => '+225 07 00 00 00 01',
            'address' => 'Plateau',
            'city' => 'Abidjan',
            'max_client_users' => '3',
            'contract_type' => 'cdi',
            'contract_starts_on' => '2026-01-01',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function clientUserData(Organization $organization, string $email): array
    {
        return [
            'organization_id' => $organization->id,
            'first_name' => 'Awa',
            'last_name' => 'Koné',
            'email' => $email,
        ];
    }
}
