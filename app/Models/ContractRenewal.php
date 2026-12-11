<?php

namespace App\Models;

use Database\Factories\ContractRenewalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Renouvellement d'un contrat : prolongation d'un CDD ou d'une consultance, changement de type ou passage en CDI.
 * Garde le type et la date de fin d'avant et d'après, pour l'historique du contrat.
 */
#[Fillable(['previous_type', 'previous_ends_on', 'new_type', 'new_ends_on'])]
class ContractRenewal extends Model
{
    /** @use HasFactory<ContractRenewalFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'previous_ends_on' => 'date',
            'new_ends_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Contract, $this>
     */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function renewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'renewed_by');
    }

    /**
     * Résumé lisible : « CDD jusqu'au 31/12/2026 → CDI ».
     */
    public function summary(): string
    {
        return $this->describe($this->previous_type, $this->previous_ends_on)
            .' → '
            .$this->describe($this->new_type, $this->new_ends_on);
    }

    private function describe(string $type, mixed $endsOn): string
    {
        $label = Contract::SHORT_TYPE_LABELS[$type] ?? $type;

        return Contract::typeHasEndDate($type) && $endsOn !== null
            ? "{$label} jusqu'au {$endsOn->format('d/m/Y')}"
            : $label;
    }
}
