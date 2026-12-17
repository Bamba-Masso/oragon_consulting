<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_the_list_shows_each_contract_with_its_company_start_type_and_due_date(): void
    {
        $manager = User::factory()->withRole('manager')->create();
        $openEnded = Contract::factory()->for(Organization::factory()->state(['name' => 'Alpha Négoce']))->create();
        $fixedTerm = Contract::factory()->fixedTerm()->for(Organization::factory()->state(['name' => 'Beta Industrie']))->create();

        $this->actingAs($manager, 'cabinet')
            ->get(route('cabinet.contracts.index'))
            ->assertOk()
            ->assertSeeInOrder(['Entreprise', 'Code contrat', 'Création', 'Début', 'Type', 'Échéance'])
            ->assertSeeInOrder([
                'Alpha Négoce',
                $openEnded->number,
                $openEnded->created_at->format('d/m/Y'),
                $openEnded->starts_on->format('d/m/Y'),
                'Sans échéance',
            ])
            ->assertSee($fixedTerm->number)
            ->assertSee('Beta Industrie')
            ->assertSee($fixedTerm->ends_on->format('d/m/Y'));
    }

    public function test_the_list_is_searched_by_code_or_company_and_filtered_by_type(): void
    {
        $manager = User::factory()->withRole('manager')->create();
        $openEnded = Contract::factory()->for(Organization::factory()->state(['name' => 'Alpha Négoce']))->create();
        $fixedTerm = Contract::factory()->fixedTerm()->for(Organization::factory()->state(['name' => 'Beta Industrie']))->create();

        $this->actingAs($manager, 'cabinet')
            ->get(route('cabinet.contracts.index', ['search' => 'Beta']))
            ->assertSee($fixedTerm->number)
            ->assertDontSee($openEnded->number);

        $this->actingAs($manager, 'cabinet')
            ->get(route('cabinet.contracts.index', ['search' => $openEnded->number]))
            ->assertSee('Alpha Négoce')
            ->assertDontSee('Beta Industrie');

        $this->actingAs($manager, 'cabinet')
            ->get(route('cabinet.contracts.index', ['type' => Contract::FIXED_TERM]))
            ->assertSee($fixedTerm->number)
            ->assertDontSee($openEnded->number);

        $this->actingAs($manager, 'cabinet')
            ->get(route('cabinet.contracts.index', ['type' => Contract::OPEN_ENDED]))
            ->assertSee($openEnded->number)
            ->assertDontSee($fixedTerm->number);
    }

    public function test_consulting_contracts_are_listed_with_their_due_date_and_filtered(): void
    {
        $manager = User::factory()->withRole('manager')->create();
        $consulting = Contract::factory()->consulting()->create();
        $openEnded = Contract::factory()->create();

        $this->actingAs($manager, 'cabinet')
            ->get(route('cabinet.contracts.index', ['type' => Contract::CONSULTING]))
            ->assertOk()
            ->assertSee('<option value="consulting"', false)
            ->assertSeeInOrder([$consulting->number, 'Consultance', $consulting->ends_on->format('d/m/Y')])
            ->assertDontSee($openEnded->number);
    }

    public function test_a_collaborator_who_cannot_view_contracts_has_neither_the_tab_nor_the_page(): void
    {
        $accountant = User::factory()->withRole('comptable')->create();

        $this->actingAs($accountant, 'cabinet')
            ->get(route('cabinet.contracts.index'))
            ->assertForbidden();

        $this->actingAs($accountant, 'cabinet')
            ->get(route('cabinet.dashboard'))
            ->assertDontSee(route('cabinet.contracts.index'));

        Role::findByName('comptable', User::GUARD)->givePermissionTo('view-contracts');

        $this->actingAs($accountant->fresh(), 'cabinet')
            ->get(route('cabinet.contracts.index'))
            ->assertOk();

        $this->actingAs($accountant->fresh(), 'cabinet')
            ->get(route('cabinet.dashboard'))
            ->assertSee(route('cabinet.contracts.index'));
    }

    public function test_contract_actions_follow_their_own_permissions(): void
    {
        $administrator = User::factory()->withRole('administrateur')->create();
        $manager = User::factory()->withRole('manager')->create();
        $contract = Contract::factory()->create();
        $terminatedContract = Contract::factory()->terminated()->create();

        foreach (['view', 'update', 'delete', 'terminate'] as $ability) {
            $this->assertTrue($administrator->can($ability, $contract), "L'administrateur doit pouvoir : {$ability}");
            $this->assertSame($ability === 'view', $manager->can($ability, $contract), "Le manager, action : {$ability}");
        }

        $this->assertTrue($administrator->can('create', Contract::class));
        $this->assertFalse($manager->can('create', Contract::class));
        $this->assertFalse($administrator->can('terminate', $terminatedContract));
    }
}
