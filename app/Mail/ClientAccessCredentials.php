<?php

namespace App\Mail;

use App\Models\ClientUser;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * E-mail d'ouverture de l'espace client : identifiant et mot de passe temporaire.
 * Avec $isResent, c'est le renvoi des identifiants (un nouveau mot de passe temporaire remplace l'ancien).
 *
 * Volontairement non mis en file d'attente (pas de ShouldQueue) : le mot de passe en clair
 * serait sinon sérialisé et stocké dans la table des jobs.
 */
class ClientAccessCredentials extends Mailable
{
    public function __construct(
        public ClientUser $clientUser,
        public string $temporaryPassword,
        public bool $isResent = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->isResent ? 'Vos identifiants Oragon Consulting' : 'Bienvenue sur Oragon Consulting',
        );
    }

    public function content(): Content
    {
        $organizationName = $this->clientUser->organization?->name;

        return new Content(
            view: 'mail.account-access',
            with: [
                'account' => $this->clientUser,
                'spaceLabel' => 'Espace client',
                'heading' => $this->isResent ? 'Vos identifiants de connexion' : 'Bienvenue sur Oragon Consulting',
                'introduction' => $this->isResent
                    ? 'Voici vos identifiants pour vous connecter à notre portail client. Un nouveau mot de passe temporaire a été créé : l\'ancien ne fonctionne plus.'
                    : 'Votre compte vient d\'être créé sur notre portail client'
                        .($organizationName ? " pour {$organizationName}" : '')
                        .'. Vous pouvez dès maintenant vous connecter sur la plateforme pour suivre vos dossiers et échanger avec notre équipe.',
                'loginUrl' => route('client.login'),
                'buttonLabel' => 'Accéder à mon espace client',
                'showUsername' => false,
            ],
        );
    }
}
