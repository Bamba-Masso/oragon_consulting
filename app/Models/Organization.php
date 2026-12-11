<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Organisation cliente du cabinet.
 */
#[Fillable([
    'name', 'legal_form', 'registration_number', 'tax_number', 'email', 'phone', 'address', 'city', 'is_active',
    'tax_regime', 'tax_office', 'teledeclarant_number', 'accounting_post', 'activity', 'activity_code',
    'activity_started_on', 'last_declaration_on', 'max_client_users',
])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory, HasUuids, RecordsActivity, SoftDeletes;

    /**
     * Formes juridiques proposées à la saisie.
     *
     * @var list<string>
     */
    public const LEGAL_FORMS = ['SARL', 'SARLU', 'SAS', 'SA', 'EI', 'EURL', 'Personne physique'];

    /**
     * Régimes d'imposition proposés à la saisie.
     *
     * @var array<string, string>
     */
    public const TAX_REGIMES = [
        'RNI' => 'Réel normal d\'imposition (RNI)',
        'RSI' => 'Réel simplifié d\'imposition (RSI)',
        'RME' => 'Régime de la micro-entreprise (RME)',
        'TEE' => 'Taxe d\'État de l\'entreprenant (TEE)',
    ];

    /**
     * Nombre de comptes actifs autorisés sur l'espace client pour une nouvelle organisation.
     */
    public const DEFAULT_MAX_CLIENT_USERS = 3;

    /**
     * Disque privé du cachet : l'image n'est servie qu'aux utilisateurs de l'entreprise et au cabinet.
     */
    public const STAMP_DISK = 'local';

    public const STAMP_DIRECTORY = 'organization-stamps';

    /**
     * Valeurs par défaut : pas de cachet tant que l'organisation n'en a pas déposé, 3 accès à l'espace client.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stamp_path' => null,
        'max_client_users' => self::DEFAULT_MAX_CLIENT_USERS,
    ];

    /**
     * Raison sociale dans le journal d'audit.
     */
    public function activityLabel(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'activity_started_on' => 'date',
            'last_declaration_on' => 'date',
            'max_client_users' => 'integer',
        ];
    }

    /**
     * @return HasMany<ClientUser, $this>
     */
    public function clientUsers(): HasMany
    {
        return $this->hasMany(ClientUser::class);
    }

    /**
     * Contrat de l'organisation avec le cabinet, créé en même temps qu'elle.
     *
     * @return HasOne<Contract, $this>
     */
    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class);
    }

    /**
     * @return HasMany<Folder, $this>
     */
    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function taxRegimeLabel(): ?string
    {
        return $this->tax_regime === null ? null : (self::TAX_REGIMES[$this->tax_regime] ?? $this->tax_regime);
    }

    /**
     * L'espace client est ouvert tant que l'organisation est active et que son contrat n'est ni terminé ni résilié.
     */
    public function canAccessClientSpace(): bool
    {
        return $this->is_active && $this->contract?->isClosed() !== true;
    }

    public function activeClientUsersCount(): int
    {
        return $this->clientUsers()->where('is_active', true)->count();
    }

    /**
     * Vrai quand tous les accès autorisés à l'espace client sont occupés par des comptes actifs.
     */
    public function hasReachedClientUsersLimit(): bool
    {
        return $this->activeClientUsersCount() >= $this->max_client_users;
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
