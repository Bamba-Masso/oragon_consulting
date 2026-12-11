<?php

namespace App\Mail;

use App\Models\Contract;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * E-mail envoyé à l'adresse de l'entreprise à la première alerte de fin de son contrat (CDD ou consultance).
 */
class ContractExpiring extends Mailable
{
    public function __construct(public Contract $contract) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Votre contrat {$this->contract->number} arrive à échéance le {$this->contract->ends_on->format('d/m/Y')}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.contract-expiring',
            with: [
                'contract' => $this->contract,
                'organization' => $this->contract->organization,
                'contactAddress' => config('mail.contact_address'),
            ],
        );
    }
}
