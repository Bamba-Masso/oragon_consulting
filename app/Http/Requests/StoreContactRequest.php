<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Formulaire « Échangeons sur vos projets » de la page d'accueil, ouvert aux visiteurs.
 * La case reCAPTCHA (v2) est vérifiée auprès de Google avant tout envoi d'e-mail.
 */
class StoreContactRequest extends FormRequest
{
    /**
     * Domaines proposés dans le formulaire (mêmes clés que la section « Nos services » de la page d'accueil).
     *
     * @var array<string, string>
     */
    public const SERVICES = [
        'comptabilite' => 'Comptabilité',
        'finance' => 'Finance',
        'fiscalite' => 'Fiscalité',
        'audit' => 'Audit et contrôle de gestion',
        'administration' => 'Administration d\'entreprises',
        'autres' => 'Autres services',
    ];

    private const RECAPTCHA_VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    /**
     * Les erreurs restent séparées de celles des autres formulaires de la page.
     *
     * @var string
     */
    protected $errorBag = 'contact';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retour sur la section contact de la page d'accueil en cas d'erreur.
     */
    protected function getRedirectUrl(): string
    {
        return route('home').'#contact';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'service' => ['required', Rule::in(array_keys(self::SERVICES))],
            'message' => ['required', 'string', 'max:3000'],
            'g-recaptcha-response' => ['required', 'string', $this->recaptchaRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Indiquez votre nom complet.',
            'name.max' => 'Le nom ne doit pas dépasser 120 caractères.',
            'company.max' => 'Le nom de l\'entreprise ne doit pas dépasser 150 caractères.',
            'email.required' => 'Indiquez votre adresse e-mail.',
            'email.email' => 'L\'adresse e-mail n\'est pas valide.',
            'email.max' => 'L\'adresse e-mail ne doit pas dépasser 150 caractères.',
            'phone.required' => 'Indiquez votre numéro de téléphone.',
            'phone.max' => 'Le numéro de téléphone ne doit pas dépasser 30 caractères.',
            'service.required' => 'Choisissez le domaine concerné.',
            'service.in' => 'Choisissez un domaine de la liste.',
            'message.required' => 'Décrivez votre besoin.',
            'message.max' => 'Le message ne doit pas dépasser 3000 caractères.',
            'g-recaptcha-response.required' => 'Cochez la case « Je ne suis pas un robot ».',
        ];
    }

    /**
     * Libellé du domaine choisi, pour l'e-mail.
     */
    public function serviceLabel(): string
    {
        return self::SERVICES[$this->validated('service')];
    }

    /**
     * Vérifie la réponse de la case reCAPTCHA auprès de Google.
     */
    private function recaptchaRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            try {
                $isHuman = Http::asForm()
                    ->timeout(10)
                    ->post(self::RECAPTCHA_VERIFY_URL, [
                        'secret' => config('services.recaptcha.secret_key'),
                        'response' => $value,
                        'remoteip' => $this->ip(),
                    ])
                    ->json('success') === true;
            } catch (Throwable $exception) {
                report($exception);
                $isHuman = false;
            }

            if (! $isHuman) {
                $fail('La vérification « Je ne suis pas un robot » a échoué. Cochez de nouveau la case.');
            }
        };
    }
}
