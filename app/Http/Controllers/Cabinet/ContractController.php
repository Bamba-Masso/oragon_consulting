<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContractRequest;
use App\Http\Requests\UpdateContractRequest;
use App\Models\Contract;
use App\Models\Organization;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;


class ContractController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Contract::class);

        $search = $request->string('search')->trim()->toString();
        $type = $request->string('type')->toString();

        $contracts = Contract::query()
            ->with('organization')
            ->whereHas('organization')
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->where('number', 'like', "%{$search}%")
                    ->orWhereHas('organization', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
            ))
            ->when(array_key_exists($type, Contract::TYPES), fn (Builder $query) => $query->where('type', $type))
            ->orderByDesc('starts_on')
            ->orderByDesc('number')
            ->paginate(15)
            ->withQueryString();

        return view('cabinet.contracts.index', [
            'contracts' => $contracts,
            'search' => $search,
            'type' => $type,
            'types' => Contract::TYPES,
            'organizationsWithoutContract' => Organization::query()->doesntHave('contract')->orderBy('name')->pluck('name', 'id'),
            'selectedOrganizationId' => $request->string('organization')->toString(),
            'services' => Service::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(StoreContractRequest $request): RedirectResponse
    {
        $contract = DB::transaction(function () use ($request): Contract {
            $organization = Organization::query()->findOrFail($request->validated('organization_id'));
            $organization->max_client_users = (int) $request->validated('max_client_users');
            $organization->updated_by = $request->user()->id;
            $organization->save();

            $contract = $organization->contract()->make($request->contractAttributes());
            $contract->created_by = $request->user()->id;
            $contract->updated_by = $request->user()->id;
            $contract->save();

            foreach ($request->serviceIds() as $serviceId) {
                $contractService = $contract->contractServices()->make(['service_id' => $serviceId, 'starts_on' => $contract->starts_on]);
                $contractService->created_by = $request->user()->id;
                $contractService->save();
            }

            return $contract;
        });

        return to_route('cabinet.contracts.index')
            ->with('status', "Le contrat n° {$contract->number} de {$contract->organization->name} a été créé.");
    }

    /**
     * Modifie le type, les dates et le nombre d'accès. Le code contrat ne change pas.
     */
    public function update(UpdateContractRequest $request, Contract $contract): RedirectResponse
    {
        DB::transaction(function () use ($request, $contract): void {
            $contract->fill($request->contractAttributes());
            $contract->updated_by = $request->user()->id;
            $contract->save();

            $organization = $contract->organization;
            $organization->max_client_users = (int) $request->validated('max_client_users');
            $organization->updated_by = $request->user()->id;
            $organization->save();
        });

        return back()->with('status', "Le contrat n° {$contract->number} a été modifié.");
    }

    public function terminate(Request $request, Contract $contract): RedirectResponse
    {
        Gate::authorize('terminate', $contract);

        $validated = $request->validateWithBag('terminateContract', [
            'terminated_on' => ['required', 'date', 'after_or_equal:'.$contract->starts_on->toDateString()],
        ], [
            'terminated_on.required' => 'Saisissez la date de résiliation.',
            'terminated_on.date' => 'Saisissez une date de résiliation valide.',
            'terminated_on.after_or_equal' => 'La résiliation ne peut pas précéder le début du contrat.',
        ]);

        $contract->terminated_on = $validated['terminated_on'];
        $contract->updated_by = $request->user()->id;
        $contract->save();

        return back()->with('status', "Le contrat n° {$contract->number} est résilié à compter du {$contract->terminated_on->format('d/m/Y')}.");
    }

    public function destroy(Contract $contract): RedirectResponse
    {
        Gate::authorize('delete', $contract);

        $contract->delete();

        return to_route('cabinet.contracts.index')
            ->with('status', "Le contrat n° {$contract->number} a été supprimé.");
    }
}
