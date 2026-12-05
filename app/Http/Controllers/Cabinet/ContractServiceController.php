<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Models\ContractService;
use App\Models\Organization;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Services souscrits dans le contrat d'une organisation : ajout d'un service et arrêt d'un service en cours.
 * Un service arrêté reste listé avec sa date de fin (historique du contrat).
 */
class ContractServiceController extends Controller
{
    public function store(Request $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $contract = $organization->contract;
        abort_if($contract === null, 404);

        $validated = $request->validateWithBag('addContractService', [
            'service_id' => ['required', 'uuid', Rule::exists(Service::class, 'id')],
            'starts_on' => ['required', 'date', 'after_or_equal:'.$contract->starts_on->toDateString()],
        ], [
            'service_id.required' => 'Choisissez un service.',
            'service_id.uuid' => 'Choisissez un service dans la liste.',
            'service_id.exists' => 'Choisissez un service dans la liste.',
            'starts_on.required' => 'Saisissez la date de début du service.',
            'starts_on.date' => 'Saisissez une date valide.',
            'starts_on.after_or_equal' => 'Le service ne peut pas commencer avant le contrat ('.$contract->starts_on->format('d/m/Y').').',
        ]);

        if ($contract->contractServices()->active()->where('service_id', $validated['service_id'])->exists()) {
            throw ValidationException::withMessages(['service_id' => 'Ce service est déjà en cours sur le contrat.'])
                ->errorBag('addContractService');
        }

        $contractService = $contract->contractServices()->make($validated);
        $contractService->created_by = $request->user()->id;
        $contractService->save();

        return to_route('cabinet.organizations.show', $organization)
            ->with('status', "Le service « {$contractService->service->name} » a été ajouté au contrat.");
    }

    /**
     * Arrête le service à la date du jour.
     */
    public function end(Organization $organization, ContractService $contractService): RedirectResponse
    {
        Gate::authorize('update', $organization);

        abort_unless($contractService->contract->organization_id === $organization->id, 404);

        if ($contractService->isActive()) {
            $contractService->ends_on = today();
            $contractService->save();
        }

        return to_route('cabinet.organizations.show', $organization)
            ->with('status', "Le service « {$contractService->service->name} » a été arrêté.");
    }
}
