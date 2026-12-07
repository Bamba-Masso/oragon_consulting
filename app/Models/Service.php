<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Service du catalogue du cabinet (comptabilité, fiscalité…), souscrit dans les contrats des entreprises.
 */
#[Fillable(['name', 'description'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory, HasUuids, RecordsActivity;

    /**
     * Nom du service dans le journal d'audit.
     */
    public function activityLabel(): string
    {
        return $this->name;
    }

    /**
     * Souscriptions de ce service dans les contrats, en cours ou arrêtées.
     *
     * @return HasMany<ContractService, $this>
     */
    public function contractServices(): HasMany
    {
        return $this->hasMany(ContractService::class);
    }
}
