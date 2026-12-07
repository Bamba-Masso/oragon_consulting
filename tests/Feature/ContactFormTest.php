<?php

namespace Tests\Feature;

use App\Mail\ContactRequestAcknowledged;
use App\Mail\ContactRequestReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private const RECAPTCHA_URL = 'https://www.google.com/recaptcha/api/siteverify';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
        config(['mail.contact_address' => 'infos@oragonconsulting-ci.com']);
    }

    /**
     * @return array<string, string>
     */
    private function validContact(array $overrides = []): array
    {
        return [
            'name' => 'Kouassi Jean',
            'company' => 'Kouassi Négoce',
            'email' => 'jean@kouassi.ci',
            'phone' => '+225 07 00 00 00 00',
            'service' => 'fiscalite',
            'message' => 'Nous souhaitons externaliser nos déclarations fiscales.',
            'g-recaptcha-response' => 'jeton-recaptcha',
            ...$overrides,
        ];
    }

    public function test_the_request_is_emailed_to_the_cabinet_and_acknowledged_to_the_visitor(): void
    {
        Http::fake([self::RECAPTCHA_URL => Http::response(['success' => true])]);

        $this->post(route('contact.store'), $this->validContact())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home').'#contact')
            ->assertSessionHas('contact_success');

        Http::assertSent(fn (Request $request): bool => $request->url() === self::RECAPTCHA_URL
            && $request['response'] === 'jeton-recaptcha');

        Mail::assertSent(ContactRequestReceived::class, fn (ContactRequestReceived $mail): bool => $mail->hasTo('infos@oragonconsulting-ci.com')
            && $mail->hasReplyTo('jean@kouassi.ci')
            && $mail->contact['service'] === 'Fiscalité');
        Mail::assertSent(ContactRequestAcknowledged::class, fn (ContactRequestAcknowledged $mail): bool => $mail->hasTo('jean@kouassi.ci'));
    }

    public function test_nothing_is_sent_when_the_recaptcha_box_is_not_checked_or_refused_by_google(): void
    {
        Http::fake([self::RECAPTCHA_URL => Http::response(['success' => false])]);

        $this->post(route('contact.store'), $this->validContact(['g-recaptcha-response' => '']))
            ->assertRedirect(route('home').'#contact')
            ->assertSessionHasErrorsIn('contact', 'g-recaptcha-response');

        $this->post(route('contact.store'), $this->validContact())
            ->assertSessionHasErrorsIn('contact', 'g-recaptcha-response');

        Mail::assertNothingSent();
    }

    public function test_the_required_fields_and_the_domain_are_validated(): void
    {
        Http::fake([self::RECAPTCHA_URL => Http::response(['success' => true])]);

        $this->post(route('contact.store'), $this->validContact([
            'name' => '',
            'email' => 'pas-un-email',
            'phone' => '',
            'service' => 'inconnu',
            'message' => '',
        ]))->assertSessionHasErrorsIn('contact', ['name', 'email', 'phone', 'service', 'message']);

        Mail::assertNothingSent();
    }

    public function test_the_home_page_form_posts_to_the_contact_route_with_the_recaptcha_box(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('action="'.route('contact.store').'"', false)
            ->assertSee('class="g-recaptcha"', false);
    }
}
