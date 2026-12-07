<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Mail\ContactRequestAcknowledged;
use App\Mail\ContactRequestReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Formulaire « Échangeons sur vos projets » : la demande part par e-mail vers l'adresse du cabinet,
 * et le visiteur reçoit un accusé de réception. Rien n'est enregistré dans l'application.
 */
class ContactController extends Controller
{
    public function __invoke(StoreContactRequest $request): RedirectResponse
    {
        /** @var array{name: string, company: ?string, email: string, phone: string, service: string, message: string} $contact */
        $contact = $request->safe()->only(['name', 'company', 'email', 'phone', 'service', 'message']);
        $contact['service'] = $request->serviceLabel();

        try {
            Mail::to(config('mail.contact_address'))->send(new ContactRequestReceived($contact));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->to(route('home').'#contact')
                ->withInput($request->except('g-recaptcha-response'))
                ->with('contact_error', 'Votre message n\'a pas pu être envoyé. Réessayez dans quelques instants ou contactez-nous par téléphone.');
        }

        // L'accusé de réception est un plus : son échec ne doit pas faire croire que la demande est perdue.
        try {
            Mail::to($contact['email'], $contact['name'])->send(new ContactRequestAcknowledged($contact));
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()->to(route('home').'#contact')
            ->with('contact_success', 'Merci, votre message a bien été envoyé. Notre équipe vous répond sous 24 heures ouvrées.');
    }
}
