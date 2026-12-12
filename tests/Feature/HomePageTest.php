<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_home_page_presents_the_six_service_domains_and_the_contact_details(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder([
                'La Comptabilité',
                'La Finance',
                'La Fiscalité',
                'L&#039;Audit et le Contrôle de Gestion',
                'L&#039;Administration d&#039;entreprises',
                'Autres Services',
            ], false)
            ->assertSee('Externalisation de la paie')
            ->assertSee('Cocody Angré les Oscars')
            ->assertSee('infos@oragonconsulting-ci.com')
            ->assertSee('www.oragonconsulting-ci.com');
    }

    public function test_each_domain_can_be_chosen_in_the_contact_form(): void
    {
        $response = $this->get(route('home'));

        foreach (['comptabilite', 'finance', 'fiscalite', 'audit', 'administration', 'autres'] as $service) {
            $response->assertSee('<option value="'.$service.'">', false)
                ->assertSee('data-contact-service="'.$service.'"', false);
        }
    }
}
