<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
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
 * un CDI le laisse ouvert, un CDD ou une consultance le ferme au lendemain de sa date de fin, une résiliation le ferme à sa date.
 * Le code contrat (OC-année-séquence) est attribué automatiquement à la création.
 */
#[Fillable(['type', 'starts_on', 'ends_on', 'terminated_on'])]
class Contract extends Model
{
    /** @use HasFactory<ContractFactory> */
    use HasFactory, HasUuids, RecordsActivity;

    public const OPEN_ENDED = 'cdi';

    public const FIXED_TERM = 'cdd';

    public const CONSULTING = 'consulting';

    /**
     * Types de contrat proposés à la saisie.
     *
     * @var array<string, string>
     */
    public const TYPES = [
        self::OPEN_ENDED => 'Durée indéterminée (CDI)',
        self::FIXED_TERM => 'Durée déterminée (CDD)',
        self::CONSULTING => 'Consultance',
    ];

    /**
     * Libellés courts des types, pour les badges et les résumés.
     *
     * @var array<string, string>
     */
    public const SHORT_TYPE_LABELS = [
        self::OPEN_ENDED => 'CDI',
        self::FIXED_TERM => 'CDD',
        self::CONSULTING => 'Consultance',
    ];

    /**
     * Types qui peuvent avoir une date de fin : alertes avant l'échéance, renouvellement et fermeture de l'espace client à la fin.
     *
     * @var list<string>
     */
    public const TYPES_WITH_END_DATE = [self::FIXED_TERM, self::CONSULTING];

    /**
     * Types dont la date de fin est obligatoire ; elle est facultative pour une consultance.
     *
     * @var list<string>
     */
    public const TYPES_REQUIRING_END_DATE = [self::FIXED_TERM];

    /**
     * Message affiché au client dont le contrat a pris fin ou a été résilié.
     */
    public const ENDED_MESSAGE = 'Le contrat de votre entreprise avec le cabinet a pris fin : l\'espace client n\'est plus accessible. Contactez le cabinet pour le renouveler.';

    /**
     * Alertes de fin de contrat (CDD ou consultance), en jours avant la date de fin, de la première à la dernière.
     *
     * @var list<int>
     */
    public const EXPIRY_ALERT_DAYS = [30, 7, 0];

    /**
     * Préfixe des codes contrat.
     */
    private const NUMBER_PREFIX = 'OC';

    protected static function booted(): void
    {
        static::creating(function (Contract $contract): void {
            $contract->number ??= self::nextNumber();
        });

        // Nouvelle échéance (renouvellement, modification) : les alertes de fin repartent de zéro.
        static::saving(function (Contract $contract): void {
            if ($contract->isDirty(['type', 'ends_on'])) {
                $contract->expiry_alert_days = null;
            }
        });
    }

    /**
     * Code du contrat dans le journal d'audit.
     */
    public function activityLabel(): string
    {
        return (string) $this->number;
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
            'expiry_alert_days' => 'integer',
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

    /**
     * Renouvellements du contrat, du plus récent au plus ancien.
     *
     * @return HasMany<ContractRenewal, $this>
     */
    public function renewals(): HasMany
    {
        return $this->hasMany(ContractRenewal::class)->latest();
    }

    /**
     * CDD ou consultance : le contrat a une date de fin.
     */
    public function hasEndDate(): bool
    {
        return self::typeHasEndDate($this->type);
    }

    public static function typeHasEndDate(?string $type): bool
    {
        return in_array($type, self::TYPES_WITH_END_DATE, true);
    }

    /**
     * Seul un contrat à date de fin sans résiliation se renouvelle, même arrivé à son terme (l'espace client rouvre alors).
     */
    public function canBeRenewed(): bool
    {
        return $this->hasEndDate() && $this->terminated_on === null;
    }

    /**
     * Nombre de jours avant la fin du contrat (0 le dernier jour, négatif une fois terminé), null sans échéance.
     */
    public function daysUntilEnd(): ?int
    {
        if (! $this->hasEndDate() || $this->ends_on === null) {
            return null;
        }

        return (int) today()->diffInDays($this->ends_on, false);
    }

    public function isTerminated(): bool
    {
        return $this->terminated_on !== null && ! $this->terminated_on->isAfter(today());
    }

    /**
     * Un contrat à date de fin prend fin le soir de cette date : dès le lendemain, l'espace client est fermé.
     */
    public function hasExpired(): bool
    {
        return $this->hasEndDate() && $this->ends_on !== null && $this->ends_on->isBefore(today());
    }

    /**
     * Contrat terminé (arrivé à sa date de fin) ou résilié : l'espace client est fermé.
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
     * « CDI », « CDD » ou « Consultance ».
     */
    public function shortTypeLabel(): string
    {
        return self::SHORT_TYPE_LABELS[$this->type] ?? $this->type;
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
