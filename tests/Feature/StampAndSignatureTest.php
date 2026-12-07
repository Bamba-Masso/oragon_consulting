<?php

namespace Tests\Feature;

use App\Models\ClientUser;
use App\Models\Contract;
use App\Models\ContractService;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StampAndSignatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_a_client_sees_their_company_and_deposits_its_stamp(): void
    {
        $clientUser = ClientUser::factory()->withRole()->create();
        $organization = $clientUser->organization;

        $this->actingAs($clientUser, 'client')
            ->get(route('client.organization'))
            ->assertOk()
            ->assertSee($organization->name)
            ->assertSee($organization->registration_number)
            ->assertSee('Aucune image déposée')
            ->assertDontSee('<img src="'.route('client.organization.stamp').'"', false);

        $this->actingAs($clientUser, 'client')
            ->put(route('client.organization.stamp.update'), ['stamp' => UploadedFile::fake()->image('cachet.png')])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('client.organization'));

        $stampPath = $organization->refresh()->stamp_path;
        $this->assertNotNull($stampPath);
        Storage::disk('local')->assertExists($stampPath);

        $this->actingAs($clientUser, 'client')
            ->get(route('client.organization'))
            ->assertSee('<img src="'.route('client.organization.stamp').'"', false);
        $this->actingAs($clientUser, 'client')
            ->get(route('client.organization.stamp'))
            ->assertOk();
    }

    public function test_a_client_sees_the_tax_details_the_contract_and_its_services(): void
    {
        $organization = Organization::factory()->create([
            'tax_regime' => 'RSI',
            'tax_office' => 'CDI Cocody',
            'activity' => 'Commerce général',
        ]);
        $clientUser = ClientUser::factory()->withRole()->for($organization)->create();
        $contract = Contract::factory()->for($organization)->create();
        $activeService = ContractService::factory()->for($contract)->create();
        $endedService = ContractService::factory()->for($contract)->ended()->create();

        $this->actingAs($clientUser, 'client')
            ->get(route('client.organization'))
            ->assertOk()
            ->assertSee(Organization::TAX_REGIMES['RSI'])
            ->assertSee('CDI Cocody')
            ->assertSee('Commerce général')
            ->assertSee($contract->number)
            ->assertSee($contract->typeLabel())
            ->assertSee($activeService->service->name)
            ->assertSee($endedService->service->name)
            ->assertSee('Arrêté');
    }

    public function test_a_client_without_contract_is_told_so(): void
    {
        $clientUser = ClientUser::factory()->withRole()->create();

        $this->actingAs($clientUser, 'client')
            ->get(route('client.organization'))
            ->assertOk()
            ->assertSee('Aucun contrat enregistré pour le moment.', false);
    }

    public function test_any_user_of_the_company_replaces_or_deletes_the_stamp(): void
    {
        $organization = Organization::factory()->create();
        $firstClientUser = ClientUser::factory()->withRole()->for($organization)->create();
        $secondClientUser = ClientUser::factory()->withRole()->for($organization)->create();

        $this->actingAs($firstClientUser, 'client')
            ->put(route('client.organization.stamp.update'), ['stamp' => UploadedFile::fake()->image('ancien.jpg')]);
        $previousStampPath = $organization->refresh()->stamp_path;

        $this->actingAs($secondClientUser, 'client')
            ->put(route('client.organization.stamp.update'), ['stamp' => UploadedFile::fake()->image('nouveau.png')])
            ->assertSessionHasNoErrors();

        $newStampPath = $organization->refresh()->stamp_path;
        $this->assertNotSame($previousStampPath, $newStampPath);
        Storage::disk('local')->assertMissing($previousStampPath);
        Storage::disk('local')->assertExists($newStampPath);

        $this->actingAs($secondClientUser, 'client')
            ->delete(route('client.organization.stamp.destroy'))
            ->assertRedirect(route('client.organization'));

        $this->assertNull($organization->refresh()->stamp_path);
        Storage::disk('local')->assertMissing($newStampPath);
    }

    public function test_the_stamp_must_be_a_png_or_jpg_image_of_at_most_2_mb(): void
    {
        $clientUser = ClientUser::factory()->withRole()->create();

        $this->actingAs($clientUser, 'client')
            ->put(route('client.organization.stamp.update'), ['stamp' => UploadedFile::fake()->create('cachet.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrorsIn('stamp', ['stamp' => 'Le cachet doit être une image.']);

        $this->actingAs($clientUser, 'client')
            ->put(route('client.organization.stamp.update'), ['stamp' => UploadedFile::fake()->image('cachet.png')->size(3000)])
            ->assertSessionHasErrorsIn('stamp', ['stamp' => 'L\'image du cachet ne doit pas dépasser 2 Mo.']);

        $this->assertNull($clientUser->organization->refresh()->stamp_path);
    }

    public function test_the_cabinet_sees_the_stamp_only_once_it_is_deposited(): void
    {
        $administrator = User::factory()->withRole('administrateur')->create();
        $organization = Organization::factory()->create();

        $this->actingAs($administrator, 'cabinet')
            ->get(route('cabinet.organizations.show', $organization))
            ->assertOk()
            ->assertDontSee(route('cabinet.organizations.stamp', $organization));
        $this->actingAs($administrator, 'cabinet')
            ->get(route('cabinet.organizations.stamp', $organization))
            ->assertNotFound();

        $organization->stamp_path = UploadedFile::fake()->image('cachet.png')->store(Organization::STAMP_DIRECTORY, Organization::STAMP_DISK);
        $organization->save();

        $this->actingAs($administrator, 'cabinet')
            ->get(route('cabinet.organizations.show', $organization))
            ->assertSee(route('cabinet.organizations.stamp', $organization));
        $this->actingAs($administrator, 'cabinet')
            ->get(route('cabinet.organizations.stamp', $organization))
            ->assertOk();

        $this->actingAs(User::factory()->withRole('comptable')->create(), 'cabinet')
            ->get(route('cabinet.organizations.stamp', $organization))
            ->assertForbidden();
    }

    public function test_a_client_only_reaches_the_stamp_of_their_own_company(): void
    {
        $otherOrganization = Organization::factory()->create();
        $otherOrganization->stamp_path = UploadedFile::fake()->image('cachet.png')->store(Organization::STAMP_DIRECTORY, Organization::STAMP_DISK);
        $otherOrganization->save();

        $clientUser = ClientUser::factory()->withRole()->create();

        $this->actingAs($clientUser, 'client')
            ->get(route('client.organization.stamp'))
            ->assertNotFound();
        $this->actingAs($clientUser, 'client')
            ->get(route('cabinet.organizations.stamp', $otherOrganization))
            ->assertRedirect(route('cabinet.login'));
    }

    public function test_a_collaborator_deposits_replaces_and_deletes_their_signature(): void
    {
        $user = User::factory()->withRole('comptable')->create();

        $this->actingAs($user, 'cabinet')
            ->get(route('cabinet.profile'))
            ->assertOk()
            ->assertSee('Ma signature')
            ->assertSee(route('cabinet.profile.signature.update'));

        $this->actingAs($user, 'cabinet')
            ->put(route('cabinet.profile.signature.update'), ['signature' => UploadedFile::fake()->image('signature.png')])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.profile'));
        $previousSignaturePath = $user->refresh()->signature_path;
        Storage::disk('local')->assertExists($previousSignaturePath);

        $this->actingAs($user, 'cabinet')
            ->get(route('cabinet.profile.signature'))
            ->assertOk();

        $this->actingAs($user, 'cabinet')
            ->put(route('cabinet.profile.signature.update'), ['signature' => UploadedFile::fake()->image('nouvelle.jpg')]);
        $newSignaturePath = $user->refresh()->signature_path;
        Storage::disk('local')->assertMissing($previousSignaturePath);
        Storage::disk('local')->assertExists($newSignaturePath);

        $this->actingAs($user, 'cabinet')
            ->delete(route('cabinet.profile.signature.destroy'))
            ->assertRedirect(route('cabinet.profile'));

        $this->assertNull($user->refresh()->signature_path);
        Storage::disk('local')->assertMissing($newSignaturePath);
        $this->actingAs($user, 'cabinet')
            ->get(route('cabinet.profile.signature'))
            ->assertNotFound();
    }

    public function test_the_signature_is_validated_and_the_client_profile_has_none(): void
    {
        $user = User::factory()->withRole('comptable')->create();

        $this->actingAs($user, 'cabinet')
            ->put(route('cabinet.profile.signature.update'), ['signature' => UploadedFile::fake()->image('signature.gif')])
            ->assertSessionHasErrorsIn('signature', ['signature' => 'La signature doit être au format PNG ou JPG.']);
        $this->assertNull($user->refresh()->signature_path);

        $this->actingAs(ClientUser::factory()->withRole()->create(), 'client')
            ->get(route('client.profile'))
            ->assertOk()
            ->assertDontSee('Ma signature');
    }
}
