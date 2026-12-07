<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Demande envoyée depuis le formulaire de contact de la page d'accueil, adressée au cabinet.
 * « Répondre » dans la messagerie écrit directement au visiteur.
 */
class ContactRequestReceived extends Mailable
{
    /**
     * @param  array{name: string, company: ?string, email: string, phone: string, service: string, message: string}  $contact
     */
    public function __construct(public array $contact) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->contact['email'], $this->contact['name'])],
            subject: "Nouvelle demande de contact — {$this->contact['service']} — {$this->contact['name']}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.contact-request',
            with: ['contact' => $this->contact],
        );
    }
}
