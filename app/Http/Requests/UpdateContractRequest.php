<?php

namespace App\Http\Requests;

use App\Models\Contract;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Modification d'un contrat : type, dates et nombre d'accès à l'espace client.
 * Le client et le code contrat ne changent pas ; les services se gèrent sur la fiche du client.
 * Erreurs dans le sac « updateContract » (une modale par ligne, repérée par le champ caché contract_id).
 */
class UpdateContractRequest extends StoreContractRequest
{
    /**
     * @var string
     */
    protected $errorBag = 'updateContract';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('contract'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = $this->contractRules();
        $rules['max_client_users'][] = $this->keepsActiveClientUsers();

        return $rules;
    }

    /**
     * La limite ne peut pas descendre sous le nombre de comptes déjà actifs.
     */
    private function keepsActiveClientUsers(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            /** @var Contract $contract */
            $contract = $this->route('contract');

            if (! is_numeric($value) || $contract->organization === null) {
                return;
            }

            $activeClientUsersCount = $contract->organization->activeClientUsersCount();

            if ((int) $value < $activeClientUsersCount) {
                $fail("Le client a déjà {$activeClientUsersCount} comptes actifs : désactivez-en avant de réduire la limite.");
            }
        };
    }
}
