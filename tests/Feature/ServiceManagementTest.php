<?php

namespace Tests\Feature;

use App\Models\ContractService;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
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

    public function test_the_catalogue_lists_the_services_with_their_actions(): void
    {
        $service = Service::factory()->create(['name' => 'Comptabilité', 'description' => 'Tenue des comptes']);

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.services.index'))
            ->assertOk()
            ->assertSee('Comptabilité')
            ->assertSee('Tenue des comptes')
            ->assertSee('create-service-modal')
            ->assertSee('edit-service-'.$service->id)
            ->assertSee('delete-service-'.$service->id);
    }

    public function test_the_catalogue_can_be_searched(): void
    {
        Service::factory()->create(['name' => 'Audit légal', 'description' => 'Contrôle des comptes']);
        Service::factory()->create(['name' => 'Fiscalité', 'description' => 'Déclarations fiscales']);

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.services.index', ['search' => 'audit']))
            ->assertOk()
            ->assertSee('Audit légal')
            ->assertDontSee('Fiscalité');

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.services.index', ['search' => 'déclarations']))
            ->assertSee('Fiscalité')
            ->assertDontSee('Audit légal');

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.services.index', ['search' => 'inexistant']))
            ->assertSee('Modifiez votre recherche.');
    }

    public function test_a_service_is_created_updated_then_deleted(): void
    {
        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.services.store'), ['name' => 'Fiscalité', 'description' => 'Déclarations et conseil'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.services.index'));

        $service = Service::sole();
        $this->assertSame($this->administrator->id, $service->created_by);

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.services.update', $service), ['service_id' => $service->id, 'name' => 'Fiscalité des entreprises', 'description' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame('Fiscalité des entreprises', $service->refresh()->name);
        $this->assertNull($service->description);

        $this->actingAs($this->administrator, 'cabinet')
            ->delete(route('cabinet.services.destroy', $service))
            ->assertRedirect(route('cabinet.services.index'))
            ->assertSessionHas('status');
        $this->assertModelMissing($service);
    }

    public function test_a_service_needs_a_unique_name(): void
    {
        Service::factory()->create(['name' => 'Comptabilité']);

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.services.store'), ['name' => 'Comptabilité'])
            ->assertSessionHasErrorsIn('storeService', ['name' => 'Un service porte déjà ce nom.']);

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.services.store'), ['name' => ''])
            ->assertSessionHasErrorsIn('storeService', ['name' => 'Saisissez le nom du service.']);

        $this->assertSame(1, Service::count());
    }

    public function test_a_service_used_in_a_contract_cannot_be_deleted(): void
    {
        $contractService = ContractService::factory()->create();

        $this->actingAs($this->administrator, 'cabinet')
            ->delete(route('cabinet.services.destroy', $contractService->service))
            ->assertSessionHas('error');

        $this->assertModelExists($contractService->service);
    }

    public function test_only_collaborators_with_the_permission_manage_the_services(): void
    {
        $accountant = User::factory()->withRole('comptable')->create();
        $direction = User::factory()->withRole('direction')->create();
        $service = Service::factory()->create();

        $this->actingAs($accountant, 'cabinet')->get(route('cabinet.services.index'))->assertForbidden();
        $this->actingAs($accountant, 'cabinet')->post(route('cabinet.services.store'), ['name' => 'Audit'])->assertForbidden();
        $this->actingAs($accountant, 'cabinet')->delete(route('cabinet.services.destroy', $service))->assertForbidden();
        $this->actingAs($accountant, 'cabinet')
            ->get(route('cabinet.dashboard'))
            ->assertDontSee(route('cabinet.services.index'));

        $this->actingAs($direction, 'cabinet')
            ->get(route('cabinet.services.index'))
            ->assertOk()
            ->assertSee($service->name);
        $this->actingAs($direction, 'cabinet')
            ->get(route('cabinet.dashboard'))
            ->assertSee(route('cabinet.services.index'));
    }
}
