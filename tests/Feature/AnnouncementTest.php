<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AnnouncementTest extends TestCase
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

    public function test_an_announcement_is_created_and_scrolls_on_the_home_page(): void
    {
        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.announcements.store'), [
                'title' => 'Fermeture du cabinet le 24 décembre',
                'content' => 'Réouverture le 26 décembre à 8 h.',
                'link_url' => 'https://oragon-consulting.test/horaires',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.announcements.index'))
            ->assertSessionHas('status');

        $announcement = Announcement::sole();
        $this->assertTrue($announcement->is_active);
        $this->assertSame($this->administrator->id, $announcement->created_by);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['id="need-finder"', 'aria-label="Annonces"', 'id="a-propos"'], false)
            ->assertSee('id="announcement-popup"', false)
            ->assertSee('Fermeture du cabinet le 24 décembre')
            ->assertSee('Réouverture le 26 décembre à 8 h.')
            ->assertSee('https://oragon-consulting.test/horaires');
    }

    public function test_content_longer_than_255_characters_is_saved_and_displayed(): void
    {
        $content = trim(str_repeat('Information importante pour nos clients. ', 10));

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.announcements.index'))
            ->assertOk()
            ->assertDontSee('maxlength="255"', false);

        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.announcements.store'), [
                'title' => 'Information importante',
                'content' => $content,
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cabinet.announcements.index'));

        $announcement = Announcement::sole();

        $this->assertSame($content, $announcement->content);
        $this->assertSame('text', Schema::getColumnType('announcements', 'content'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($content);
    }

    public function test_only_active_announcements_are_shown_and_no_banner_without_any(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('aria-label="Annonces"', false)
            ->assertDontSee('id="announcement-popup"', false);

        Announcement::factory()->create(['title' => 'Annonce affichée']);
        Announcement::factory()->inactive()->create(['title' => 'Annonce masquée']);

        $this->get(route('home'))
            ->assertSee('Annonce affichée')
            ->assertDontSee('Annonce masquée');
    }

    public function test_an_announcement_is_updated_hidden_then_deleted(): void
    {
        $announcement = Announcement::factory()->create(['title' => 'Ancien titre']);

        $this->actingAs($this->administrator, 'cabinet')
            ->put(route('cabinet.announcements.update', $announcement), [
                'announcement_id' => $announcement->id,
                'title' => 'Nouveau titre',
                'content' => '',
                'link_url' => '',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Nouveau titre', $announcement->refresh()->title);
        $this->assertNull($announcement->content);

        $this->actingAs($this->administrator, 'cabinet')
            ->patch(route('cabinet.announcements.activation', $announcement))
            ->assertRedirect(route('cabinet.announcements.index'));
        $this->assertFalse($announcement->refresh()->is_active);

        $this->actingAs($this->administrator, 'cabinet')
            ->delete(route('cabinet.announcements.destroy', $announcement))
            ->assertRedirect(route('cabinet.announcements.index'));
        $this->assertModelMissing($announcement);
    }

    public function test_the_list_is_filtered_by_status(): void
    {
        Announcement::factory()->create(['title' => 'Annonce active']);
        Announcement::factory()->inactive()->create(['title' => 'Annonce désactivée']);

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.announcements.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Annonce active')
            ->assertDontSee('Annonce désactivée');

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.announcements.index', ['status' => 'inactive']))
            ->assertSee('Annonce désactivée')
            ->assertDontSee('Annonce active');

        $this->actingAs($this->administrator, 'cabinet')
            ->get(route('cabinet.announcements.index'))
            ->assertSee('Annonce active')
            ->assertSee('Annonce désactivée');
    }

    public function test_an_announcement_needs_a_title_and_a_valid_link(): void
    {
        $this->actingAs($this->administrator, 'cabinet')
            ->post(route('cabinet.announcements.store'), ['title' => '', 'link_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrorsIn('storeAnnouncement', ['title', 'link_url']);

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_only_collaborators_with_the_permission_manage_the_announcements(): void
    {
        $accountant = User::factory()->withRole('comptable')->create();
        $direction = User::factory()->withRole('direction')->create();
        $announcement = Announcement::factory()->create();

        $this->actingAs($accountant, 'cabinet')->get(route('cabinet.announcements.index'))->assertForbidden();
        $this->actingAs($accountant, 'cabinet')
            ->post(route('cabinet.announcements.store'), ['title' => 'Annonce'])
            ->assertForbidden();
        $this->actingAs($accountant, 'cabinet')
            ->delete(route('cabinet.announcements.destroy', $announcement))
            ->assertForbidden();
        $this->actingAs($accountant, 'cabinet')
            ->get(route('cabinet.dashboard'))
            ->assertDontSee(route('cabinet.announcements.index'));

        $this->actingAs($direction, 'cabinet')
            ->get(route('cabinet.announcements.index'))
            ->assertOk()
            ->assertSee($announcement->title);
        $this->actingAs($direction, 'cabinet')
            ->get(route('cabinet.dashboard'))
            ->assertSee(route('cabinet.announcements.index'));
    }
}
