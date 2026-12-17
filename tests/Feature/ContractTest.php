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

    public function test_a_client_is_created_alone_then_its_contract_with_the_chosen_services(): void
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
            ])
            ->assertSessionHasNoErrors();

        $organization = $this->createdOrganization();
        $this->assertSame('RSI', $organization->tax_regime);
        $this->assertSame('NTD-123456', $organization->teledeclarant_number);
        $this->assertNull($organization->contract);

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.organizations.show', $organization))
            ->assertOk()
            ->assertSee('Aucun contrat enregistré pour ce client.')
            ->assertSee(route('cabinet.contracts.index', ['organization' => $organization->id]), false);

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.contracts.index', ['organization' => $organization->id]))
            ->assertOk()
            ->assertSee('<option value="'.$organization->id.'" selected', false);

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.contracts.store'), [
                ...$this->contractData($organization),
                'type' => 'cdd',
                'ends_on' => '2026-12-31',
                'max_client_users' => '5',
                'services' => [$accounting->id, $taxation->id],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.contracts.index'));

        $contract = $organization->refresh()->contract;
        $this->assertSame('OC-'.now()->year.'-0008', $contract->number);
        $this->assertSame(Contract::FIXED_TERM, $contract->type);
        $this->assertSame('2026-12-31', $contract->ends_on->toDateString());
        $this->assertSame($this->administrator->id, $contract->created_by);
        $this->assertSame(5, $organization->max_client_users);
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
            ->assertSee('0 / 5');

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.contracts.store'), $this->contractData($organization))
            ->assertSessionHasErrorsIn('storeContract', ['organization_id' => 'Ce client a déjà un contrat.']);
        $this->assertSame(1, Contract::where('organization_id', $organization->id)->count());
    }

    public function test_a_fixed_term_contract_needs_its_end_date_and_an_open_ended_one_has_none(): void
    {
        $organization = Organization::factory()->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.contracts.store'), [...$this->contractData($organization), 'type' => 'cdd'])
            ->assertSessionHasErrorsIn('storeContract', ['ends_on' => 'Saisissez la date de fin du CDD.']);

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.contracts.store'), [...$this->contractData($organization), 'ends_on' => '2020-01-01'])
            ->assertSessionHasNoErrors();

        $this->assertNull($organization->refresh()->contract->ends_on);
    }

    public function test_a_consulting_contract_may_have_no_end_date(): void
    {
        $organization = Organization::factory()->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.contracts.store'), [...$this->contractData($organization), 'type' => Contract::CONSULTING])
            ->assertSessionHasNoErrors();

        $contract = $organization->refresh()->contract;
        $this->assertSame(Contract::CONSULTING, $contract->type);
        $this->assertNull($contract->ends_on);
        $this->assertNull($contract->daysUntilEnd());
        $this->assertTrue($contract->canBeRenewed());

        $this->travelTo(today()->addYears(2));
        $this->assertFalse($contract->refresh()->isClosed());
    }

    public function test_a_consulting_contract_with_an_end_date_closes_the_client_space_once_ended(): void
    {
        $organization = Organization::factory()->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.contracts.store'), [
                ...$this->contractData($organization),
                'type' => Contract::CONSULTING,
                'starts_on' => today()->toDateString(),
                'ends_on' => today()->addMonth()->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        $contract = $organization->refresh()->contract;
        $this->assertSame(Contract::CONSULTING, $contract->type);
        $this->assertTrue($contract->ends_on->isSameDay(today()->addMonth()));
        $this->assertFalse($contract->isClosed());

        $this->travelTo(today()->addMonth()->addDay());
        $this->assertTrue($contract->refresh()->isClosed());
    }

    public function test_updating_the_contract_keeps_its_code_and_the_client_untouched(): void
    {
        $contract = Contract::factory()->create();
        $number = $contract->number;
        $organizationName = $contract->organization->name;

        $this->actingAs($this->administrator, 'cabinet')
            ->from(route('cabinet.contracts.index'))
            ->put(route('cabinet.contracts.update', $contract), [
                'contract_id' => $contract->id,
                'type' => 'cdd',
                'starts_on' => '2026-01-01',
                'ends_on' => '2027-06-30',
                'max_client_users' => '4',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.contracts.index'));

        $contract->refresh();
        $this->assertSame($number, $contract->number);
        $this->assertSame(Contract::FIXED_TERM, $contract->type);
        $this->assertSame('2027-06-30', $contract->ends_on->toDateString());
        $this->assertSame(4, $contract->organization->max_client_users);
        $this->assertSame($organizationName, $contract->organization->name);
    }

    public function test_a_terminated_contract_closes_the_client_space_and_cannot_be_terminated_twice(): void
    {
        $contract = Contract::factory()->create(['starts_on' => '2026-01-01']);

        $this->actingAs($this->administrator, 'cabinet')
            ->patch(route('cabinet.contracts.terminate', $contract), ['terminated_on' => '2025-12-31'])
            ->assertSessionHasErrorsIn('terminateContract', ['terminated_on' => 'La résiliation ne peut pas précéder le début du contrat.']);

        $this->actingAs($this->administrator, 'cabinet')
            ->patch(route('cabinet.contracts.terminate', $contract), ['terminated_on' => today()->toDateString()])
            ->assertSessionHasNoErrors();

        $contract->refresh();
        $this->assertTrue($contract->terminated_on->isToday());
        $this->assertTrue($contract->isClosed());

        $this->actingAs($this->administrator, 'cabinet')
            ->patch(route('cabinet.contracts.terminate', $contract), ['terminated_on' => today()->toDateString()])
            ->assertForbidden();
    }

    public function test_deleting_a_contract_keeps_the_client_without_contract(): void
    {
        $contractService = ContractService::factory()->create();
        $contract = $contractService->contract;
        $organization = $contract->organization;

        $this->actingAs($this->administrator, 'cabinet')
            ->delete(route('cabinet.contracts.destroy', $contract))
            ->assertRedirect(route('cabinet.contracts.index'));

        $this->assertModelMissing($contract);
        $this->assertModelMissing($contractService);
        $this->assertModelExists($organization);
        $this->assertNull($organization->refresh()->contract);
    }

    public function test_a_collaborator_who_only_views_contracts_cannot_change_them(): void
    {
        $manager = User::factory()->withRole('manager')->create();
        $contract = Contract::factory()->create();

        $this->actingAs($manager, 'cabinet')
            ->get(route('cabinet.contracts.index'))
            ->assertOk()
            ->assertDontSee('create-contract-modal')
            ->assertDontSee(route('cabinet.contracts.update', $contract));

        $this->actingAs($manager, 'cabinet')
            ->post(route('cabinet.contracts.store'), $this->contractData(Organization::factory()->create()))
            ->assertForbidden();
        $this->actingAs($manager, 'cabinet')
            ->put(route('cabinet.contracts.update', $contract), ['type' => 'cdi', 'starts_on' => '2026-01-01', 'max_client_users' => '3'])
            ->assertForbidden();
        $this->actingAs($manager, 'cabinet')
            ->patch(route('cabinet.contracts.terminate', $contract), ['terminated_on' => today()->toDateString()])
            ->assertForbidden();
        $this->actingAs($manager, 'cabinet')
            ->delete(route('cabinet.contracts.destroy', $contract))
            ->assertForbidden();

        $this->assertModelExists($contract);
        $this->assertNull($contract->refresh()->terminated_on);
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
        $contract = Contract::factory()->for($organization)->create();
        ClientUser::factory()->count(2)->for($organization)->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.contracts.update', $contract), [...$this->contractData($organization), 'max_client_users' => '1'])
            ->assertSessionHasErrorsIn('updateContract', ['max_client_users' => 'Le client a déjà 2 comptes actifs : désactivez-en avant de réduire la limite.']);

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.contracts.update', $contract), [...$this->contractData($organization), 'max_client_users' => '2'])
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
        ];
    }

    /**
     * @return array<string, string>
     */
    private function contractData(Organization $organization): array
    {
        return [
            'organization_id' => $organization->id,
            'type' => 'cdi',
            'starts_on' => '2026-01-01',
            'max_client_users' => '3',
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
