<?php

namespace App\Http\Requests;

use App\Models\Contract;
use App\Models\Organization;
use App\Models\Service;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création du contrat d'un client (un seul contrat par client). Son code est attribué automatiquement.
 * Erreurs dans le sac « storeContract » : la page des contrats porte aussi les modales de modification.
 */
class StoreContractRequest extends FormRequest
{
    /**
     * @var string
     */
    protected $errorBag = 'storeContract';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Contract::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'organization_id' => [
                'required',
                'uuid',
                Rule::exists(Organization::class, 'id')->withoutTrashed(),
                Rule::unique(Contract::class, 'organization_id'),
            ],
            ...$this->contractRules(),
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
            'date' => 'Saisissez une date valide pour le champ « :attribute ».',
            'organization_id.uuid' => 'Choisissez un client dans la liste.',
            'organization_id.exists' => 'Choisissez un client dans la liste.',
            'organization_id.unique' => 'Ce client a déjà un contrat.',
            'type.in' => 'Choisissez un type de contrat dans la liste.',
            'ends_on.required_if' => 'Saisissez la date de fin du CDD.',
            'ends_on.after_or_equal' => 'La fin du contrat ne peut pas précéder son début.',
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
            'organization_id' => 'client',
            'type' => 'type de contrat',
            'starts_on' => 'début du contrat',
            'ends_on' => 'fin du contrat',
            'max_client_users' => 'nombre d\'accès à l\'espace client',
        ];
    }

    /**
     * Données validées du contrat. Un CDI n'a pas de date de fin.
     *
     * @return array{type: string, starts_on: string, ends_on: ?string}
     */
    public function contractAttributes(): array
    {
        $validated = $this->validated();

        return [
            'type' => $validated['type'],
            'starts_on' => $validated['starts_on'],
            'ends_on' => Contract::typeHasEndDate($validated['type']) ? ($validated['ends_on'] ?? null) : null,
        ];
    }

    /**
     * Services cochés à la création du contrat.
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
    protected function contractRules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(array_keys(Contract::TYPES))],
            'starts_on' => ['required', 'date'],
            'ends_on' => [
                'exclude_unless:type,'.implode(',', Contract::TYPES_WITH_END_DATE),
                'required_if:type,'.implode(',', Contract::TYPES_REQUIRING_END_DATE),
                'nullable',
                'date',
                'after_or_equal:starts_on',
            ],
            'max_client_users' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}
