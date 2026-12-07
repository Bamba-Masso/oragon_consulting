<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Database\Factories\ContractServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Service souscrit dans un contrat (table pivot contract_services), avec ses dates.
 * Un service arrêté garde sa ligne et sa date de fin : c'est l'historique du contrat.
 */
#[Fillable(['service_id', 'starts_on', 'ends_on'])]
class ContractService extends Model
{
    /** @use HasFactory<ContractServiceFactory> */
    use HasFactory, HasUuids, RecordsActivity;

    /**
     * Service et contrat concernés dans le journal d'audit (« Comptabilité — OC-2026-0001 »).
     * Lus par requête : la ligne peut être traitée dans une boucle, sans relation chargée.
     */
    public function activityLabel(): string
    {
        $serviceName = Service::query()->whereKey($this->service_id)->value('name');
        $contractNumber = Contract::query()->whereKey($this->contract_id)->value('number');

        return trim("{$serviceName} — {$contractNumber}", ' —');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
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
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function isActive(): bool
    {
        return $this->ends_on === null;
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('ends_on');
    }
}
