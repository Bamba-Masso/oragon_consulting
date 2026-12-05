<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * E-mail d'ouverture d'un compte collaborateur : nom d'utilisateur, e-mail et mot de passe temporaire.
 * Avec $isResent, c'est le renvoi des identifiants (un nouveau mot de passe temporaire remplace l'ancien).
 *
 * Volontairement non mis en file d'attente (pas de ShouldQueue) : le mot de passe en clair
 * serait sinon sérialisé et stocké dans la table des jobs.
 */
class StaffAccessCredentials extends Mailable
{
    public function __construct(
        public User $user,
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
        $roleLabel = $this->user->role_label;

        return new Content(
            view: 'mail.account-access',
            with: [
                'account' => $this->user,
                'spaceLabel' => 'Espace collaborateur',
                'heading' => $this->isResent ? 'Vos identifiants de connexion' : 'Bienvenue sur Oragon Consulting',
                'introduction' => $this->isResent
                    ? 'Voici vos identifiants pour vous connecter à l\'espace collaborateur. Un nouveau mot de passe temporaire a été créé : l\'ancien ne fonctionne plus.'
                    : 'Votre compte vient d\'être créé dans l\'espace collaborateur'
                        .($roleLabel ? " avec le profil {$roleLabel}" : '')
                        .'. Vous pouvez dès maintenant vous connecter sur la plateforme.',
                'loginUrl' => route('cabinet.login'),
                'buttonLabel' => 'Accéder à mon espace',
                'showUsername' => true,
            ],
        );
    }
}
