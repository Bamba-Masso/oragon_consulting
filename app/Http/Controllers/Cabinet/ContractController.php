<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Onglet « Contrats » : liste des contrats des organisations clientes, avec recherche et filtre par type.
 * Le contrat se gère depuis la fiche de l'organisation : la liste est accessible à qui peut consulter les organisations.
 */
class ContractController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Organization::class);

        $search = $request->string('search')->trim()->toString();
        $type = $request->string('type')->toString();

        $contracts = Contract::query()
            ->with('organization')
            ->whereHas('organization')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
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
        ]);
    }
}
