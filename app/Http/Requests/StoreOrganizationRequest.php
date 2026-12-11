<?php

namespace App\Http\Requests;

use App\Models\Contract;
use App\Models\Organization;
use App\Models\Service;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class StoreOrganizationRequest extends FormRequest
{
    /**
     * Champs du formulaire qui concernent le contrat et non l'organisation.
     *
     * @var list<string>
     */
    private const CONTRACT_FIELDS = ['contract_type', 'contract_starts_on', 'contract_ends_on', 'contract_terminated_on', 'services'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Organization::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->organizationRules(),
            'services' => ['nullable', 'array'],
            'services.*' => ['uuid', Rule::exists(Service::class, 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Le champ « :attribute » est obligatoire.',
            'max' => 'Le champ « :attribute » ne doit pas dépasser :max caractères.',
            'email' => 'Saisissez une adresse e-mail valide.',
            'in' => 'Choisissez une forme juridique dans la liste.',
            'unique' => 'Ce :attribute est déjà utilisé par une autre organisation.',
            'date' => 'Saisissez une date valide pour le champ « :attribute ».',
            'before_or_equal' => 'La date du champ « :attribute » ne peut pas être dans le futur.',
            'tax_regime.in' => 'Choisissez un régime d\'imposition dans la liste.',
            'contract_type.in' => 'Choisissez un type de contrat dans la liste.',
            'contract_ends_on.required_if' => 'Saisissez la date de fin du CDD.',
            'contract_ends_on.after_or_equal' => 'La fin du contrat ne peut pas précéder son début.',
            'contract_terminated_on.after_or_equal' => 'La résiliation ne peut pas précéder le début du contrat.',
            'max_client_users.integer' => 'Saisissez un nombre entier d\'accès.',
            'max_client_users.min' => 'Autorisez au moins :min accès à l\'espace client.',
            'max_client_users.max' => 'Le nombre d\'accès ne peut pas dépasser :max.',
            'services.*.uuid' => 'Choisissez les services dans la liste.',
            'services.*.exists' => 'Choisissez les services dans la liste.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'raison sociale',
            'legal_form' => 'forme juridique',
            'registration_number' => 'numéro RCCM',
            'tax_number' => 'numéro de compte contribuable',
            'email' => 'e-mail',
            'phone' => 'téléphone',
            'address' => 'adresse',
            'city' => 'ville',
            'tax_regime' => 'régime d\'imposition',
            'tax_office' => 'centre des impôts',
            'teledeclarant_number' => 'numéro télédéclarant',
            'accounting_post' => 'poste comptable',
            'activity' => 'activité',
            'activity_code' => 'code activité',
            'activity_started_on' => 'date de début d\'activité',
            'last_declaration_on' => 'date de la dernière déclaration',
            'max_client_users' => 'nombre d\'accès à l\'espace client',
            'contract_type' => 'type de contrat',
            'contract_starts_on' => 'début du contrat',
            'contract_ends_on' => 'fin du contrat',
            'contract_terminated_on' => 'date de résiliation',
        ];
    }

    /**
     * Données validées propres à l'organisation.
     *
     * @return array<string, mixed>
     */
    public function organizationAttributes(): array
    {
        return Arr::except($this->validated(), self::CONTRACT_FIELDS);
    }

    /**
     * Données validées du contrat. Un CDI n'a pas de date de fin.
     *
     * @return array<string, mixed>
     */
    public function contractAttributes(): array
    {
        $validated = $this->validated();

        return [
            'type' => $validated['contract_type'],
            'starts_on' => $validated['contract_starts_on'],
            'ends_on' => Contract::typeHasEndDate($validated['contract_type']) ? ($validated['contract_ends_on'] ?? null) : null,
            ...(array_key_exists('contract_terminated_on', $validated) ? ['terminated_on' => $validated['contract_terminated_on']] : []),
        ];
    }

    /**
     * Services cochés à la création de l'organisation.
     *
     * @return list<string>
     */
    public function serviceIds(): array
    {
        return array_values(array_unique($this->validated('services') ?? []));
    }

    /**
     * Règles communes à la création et à la modification.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function organizationRules(?Organization $ignoredOrganization = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'legal_form' => ['required', 'string', Rule::in(Organization::LEGAL_FORMS)],
            'registration_number' => ['required', 'string', 'max:255', Rule::unique(Organization::class)->ignore($ignoredOrganization)],
            'tax_number' => ['required', 'string', 'max:255', Rule::unique(Organization::class)->ignore($ignoredOrganization)],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'tax_regime' => ['nullable', 'string', Rule::in(array_keys(Organization::TAX_REGIMES))],
            'tax_office' => ['nullable', 'string', 'max:255'],
            'teledeclarant_number' => ['nullable', 'string', 'max:50'],
            'accounting_post' => ['nullable', 'string', 'max:255'],
            'activity' => ['nullable', 'string', 'max:255'],
            'activity_code' => ['nullable', 'string', 'max:50'],
            'activity_started_on' => ['nullable', 'date', 'before_or_equal:today'],
            'last_declaration_on' => ['nullable', 'date', 'before_or_equal:today'],
            'max_client_users' => ['required', 'integer', 'min:1', 'max:100', $this->keepsActiveClientUsers($ignoredOrganization)],
            'contract_type' => ['required', 'string', Rule::in(array_keys(Contract::TYPES))],
            'contract_starts_on' => ['required', 'date'],
            'contract_ends_on' => [
                'exclude_unless:contract_type,'.implode(',', Contract::TYPES_WITH_END_DATE),
                'required_if:contract_type,'.implode(',', Contract::TYPES_REQUIRING_END_DATE),
                'nullable',
                'date',
                'after_or_equal:contract_starts_on',
            ],
        ];
    }

    /**
     * La limite ne peut pas descendre sous le nombre de comptes déjà actifs.
     */
    private function keepsActiveClientUsers(?Organization $organization): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($organization): void {
            if ($organization === null || ! is_numeric($value)) {
                return;
            }

            $activeClientUsersCount = $organization->activeClientUsersCount();

            if ((int) $value < $activeClientUsersCount) {
                $fail("L'organisation a déjà {$activeClientUsersCount} comptes actifs : désactivez-en avant de réduire la limite.");
            }
        };
    }
}
