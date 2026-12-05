<?php

namespace App\Models;

use Database\Factories\ContractFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Contrat de l'entreprise avec le cabinet (un par entreprise). Il décide de l'accès à l'espace client :
 * un CDI le laisse ouvert, un CDD le ferme au lendemain de sa date de fin, une résiliation le ferme à sa date.
 * Le code contrat (OC-année-séquence) est attribué automatiquement à la création.
 */
#[Fillable(['type', 'starts_on', 'ends_on', 'terminated_on'])]
class Contract extends Model
{
    /** @use HasFactory<ContractFactory> */
    use HasFactory, HasUuids;

    public const OPEN_ENDED = 'cdi';

    public const FIXED_TERM = 'cdd';

    /**
     * Types de contrat proposés à la saisie.
     *
     * @var array<string, string>
     */
    public const TYPES = [
        self::OPEN_ENDED => 'Durée indéterminée (CDI)',
        self::FIXED_TERM => 'Durée déterminée (CDD)',
    ];

    /**
     * Message affiché au client dont le contrat a pris fin ou a été résilié.
     */
    public const ENDED_MESSAGE = 'Le contrat de votre entreprise avec le cabinet a pris fin : l\'espace client n\'est plus accessible. Contactez le cabinet pour le renouveler.';

    /**
     * Préfixe des codes contrat.
     */
    private const NUMBER_PREFIX = 'OC';

    protected static function booted(): void
    {
        static::creating(function (Contract $contract): void {
            $contract->number ??= self::nextNumber();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'terminated_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Services souscrits, en cours ou arrêtés.
     *
     * @return HasMany<ContractService, $this>
     */
    public function contractServices(): HasMany
    {
        return $this->hasMany(ContractService::class);
    }

    public function isFixedTerm(): bool
    {
        return $this->type === self::FIXED_TERM;
    }

    public function isTerminated(): bool
    {
        return $this->terminated_on !== null && ! $this->terminated_on->isAfter(today());
    }

    /**
     * Un CDD prend fin le soir de sa date de fin : dès le lendemain, l'espace client est fermé.
     */
    public function hasExpired(): bool
    {
        return $this->isFixedTerm() && $this->ends_on !== null && $this->ends_on->isBefore(today());
    }

    /**
     * Contrat terminé (CDD arrivé à son terme) ou résilié : l'espace client est fermé.
     */
    public function isClosed(): bool
    {
        return $this->isTerminated() || $this->hasExpired();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isTerminated() => 'Résilié',
            $this->hasExpired() => 'Terminé',
            default => 'En cours',
        };
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /**
     * Code suivant de l'année en cours : OC-2026-0001, OC-2026-0002…
     */
    public static function nextNumber(): string
    {
        $prefix = self::NUMBER_PREFIX.'-'.now()->year.'-';

        $lastNumber = static::query()
            ->where('number', 'like', $prefix.'%')
            ->orderByDesc('number')
            ->value('number');

        $sequence = $lastNumber === null ? 1 : ((int) Str::afterLast($lastNumber, '-')) + 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
