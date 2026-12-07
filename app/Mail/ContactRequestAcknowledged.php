<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Accusé de réception envoyé au visiteur après sa demande de contact.
 */
class ContactRequestAcknowledged extends Mailable
{
    /**
     * @param  array{name: string, company: ?string, email: string, phone: string, service: string, message: string}  $contact
     */
    public function __construct(public array $contact) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nous avons bien reçu votre demande — '.config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.contact-acknowledgement',
            with: ['contact' => $this->contact],
        );
    }
}
