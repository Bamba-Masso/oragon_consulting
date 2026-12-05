<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Catalogue des services du cabinet, souscrits dans les contrats des entreprises.
 * Les formulaires sont des modales de la liste.
 */
class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Service::class);

        $search = $request->string('search')->trim()->toString();

        return view('cabinet.services.index', [
            'services' => Service::query()
                ->when($search !== '', fn (Builder $query) => $query->whereAny(['name', 'description'], 'like', "%{$search}%"))
                ->withCount('contractServices')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Service::class);

        $service = new Service($request->validateWithBag('storeService', $this->rules(), $this->messages()));
        $service->created_by = $request->user()->id;
        $service->updated_by = $request->user()->id;
        $service->save();

        return to_route('cabinet.services.index')
            ->with('status', "Le service « {$service->name} » a été ajouté.");
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        Gate::authorize('update', $service);

        $service->fill($request->validateWithBag('updateService', $this->rules($service), $this->messages()));
        $service->updated_by = $request->user()->id;
        $service->save();

        return to_route('cabinet.services.index')
            ->with('status', "Le service « {$service->name} » a été mis à jour.");
    }

    /**
     * Un service souscrit dans au moins un contrat ne se supprime pas : les contrats perdraient leur historique.
     */
    public function destroy(Service $service): RedirectResponse
    {
        Gate::authorize('delete', $service);

        $contractsCount = $service->contractServices()->distinct('contract_id')->count('contract_id');

        if ($contractsCount > 0) {
            return to_route('cabinet.services.index')->with('error',
                "Le service « {$service->name} » figure sur {$contractsCount} contrat(s) : il ne peut pas être supprimé.");
        }

        $service->delete();

        return to_route('cabinet.services.index')
            ->with('status', "Le service « {$service->name} » a été supprimé.");
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(?Service $ignoredService = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique(Service::class)->ignore($ignoredService)],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required' => 'Saisissez le nom du service.',
            'name.max' => 'Le nom ne doit pas dépasser :max caractères.',
            'name.unique' => 'Un service porte déjà ce nom.',
            'description.max' => 'La description ne doit pas dépasser :max caractères.',
        ];
    }
}
