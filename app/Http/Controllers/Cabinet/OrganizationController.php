<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Requests\UpdateOrganizationRequest;
use App\Imports\OrganizationImport;
use App\Models\Contract;
use App\Models\Folder;
use App\Models\Organization;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Exceptions\NoTypeDetectedException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gestion des organisations clientes par le cabinet.
 */
class OrganizationController extends Controller
{
    /**
     * Statuts proposés dans le filtre de la liste.
     *
     * @var array<string, string>
     */
    private const STATUS_FILTERS = ['active' => 'Actives', 'inactive' => 'Désactivées'];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Organization::class);

        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->toString();

        $organizations = Organization::query()
            ->when($search !== '', fn (Builder $query) => $query->whereAny(
                ['name', 'registration_number', 'tax_number', 'email', 'city'],
                'like',
                "%{$search}%",
            ))
            ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->withCount(['clientUsers', 'folders'])
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('cabinet.organizations.index', [
            'organizations' => $organizations,
            'search' => $search,
            'status' => $status,
            'statusFilters' => self::STATUS_FILTERS,
            'services' => Service::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Le formulaire est une modale de la liste (vue cabinet.organizations.create).
     */
    public function store(StoreOrganizationRequest $request): RedirectResponse
    {
        $organization = DB::transaction(function () use ($request): Organization {
            $organization = new Organization($request->organizationAttributes());
            $organization->created_by = $request->user()->id;
            $organization->updated_by = $request->user()->id;
            $organization->save();

            $contract = $this->saveContract($organization, $request);

            foreach ($request->serviceIds() as $serviceId) {
                $contractService = $contract->contractServices()->make(['service_id' => $serviceId, 'starts_on' => $contract->starts_on]);
                $contractService->created_by = $request->user()->id;
                $contractService->save();
            }

            return $organization;
        });

        return to_route('cabinet.organizations.show', $organization)
            ->with('status', "L'organisation a été créée avec le contrat n° {$organization->contract->number}.");
    }

    /**
     * Fiche de l'organisation : son contrat et ses services, ses utilisateurs du portail
     * et les dossiers que le collaborateur peut voir.
     */
    public function show(Request $request, Organization $organization): View
    {
        Gate::authorize('view', $organization);

        $organization->load([
            'clientUsers' => fn ($query) => $query->orderBy('last_name')->orderBy('first_name'),
            'contract.contractServices' => fn ($query) => $query->with('service')->orderByRaw('ends_on is not null')->orderByDesc('starts_on'),
            'contract.renewals.renewer',
        ]);

        $folders = $organization->folders()
            ->visibleTo($request->user())
            ->with(['status', 'managers'])
            ->latest()
            ->get();

        return view('cabinet.organizations.show', [
            'organization' => $organization,
            'folders' => $folders,
            'hiddenFoldersCount' => $organization->folders()->count() - $folders->count(),
            'services' => Service::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Cachet déposé par l'organisation depuis l'espace client, servi depuis le disque privé.
     */
    public function stamp(Organization $organization): StreamedResponse
    {
        Gate::authorize('view', $organization);

        abort_unless(
            $organization->stamp_path !== null && Storage::disk(Organization::STAMP_DISK)->exists($organization->stamp_path),
            404,
        );

        return Storage::disk(Organization::STAMP_DISK)->response($organization->stamp_path, null, ['Cache-Control' => 'private, no-store']);
    }

    public function edit(Organization $organization): View
    {
        Gate::authorize('update', $organization);

        return view('cabinet.organizations.edit', [
            'organization' => $organization->load('contract'),
        ]);
    }

    public function update(UpdateOrganizationRequest $request, Organization $organization): RedirectResponse
    {
        DB::transaction(function () use ($request, $organization): void {
            $organization->fill($request->organizationAttributes());
            $organization->updated_by = $request->user()->id;
            $organization->save();

            $this->saveContract($organization, $request);
        });

        return to_route('cabinet.organizations.show', $organization)
            ->with('status', 'Les informations de l\'organisation ont été enregistrées.');
    }

    /**
     * Crée le contrat de l'organisation (son code est alors attribué) ou met à jour le contrat existant.
     */
    private function saveContract(Organization $organization, StoreOrganizationRequest $request): Contract
    {
        $contract = $organization->contract ?? $organization->contract()->make();
        $contract->fill($request->contractAttributes());
        $contract->created_by ??= $request->user()->id;
        $contract->updated_by = $request->user()->id;
        $contract->save();

        $organization->setRelation('contract', $contract);

        return $contract;
    }

    /**
     * Désactive ou réactive l'organisation. Désactivée, ses utilisateurs ne peuvent plus se connecter.
     */
    public function toggleActivation(Request $request, Organization $organization): RedirectResponse
    {
        Gate::authorize($organization->is_active ? 'lock' : 'unlock', $organization);

        $organization->is_active = ! $organization->is_active;
        $organization->updated_by = $request->user()->id;
        $organization->save();

        return back()->with('status', $organization->is_active
            ? 'L\'organisation a été réactivée : ses utilisateurs peuvent de nouveau se connecter.'
            : 'L\'organisation a été désactivée : ses utilisateurs ne peuvent plus se connecter.');
    }

    /**
     * Suppression logique, uniquement pour une organisation sans dossier :
     * une organisation qui a un historique se désactive.
     */
    public function destroy(Organization $organization): RedirectResponse
    {
        Gate::authorize('delete', $organization);

        if (Folder::withTrashed()->whereBelongsTo($organization)->exists()) {
            return back()->with('error', 'Cette organisation a des dossiers : désactivez-la plutôt que de la supprimer.');
        }

        // Ses utilisateurs du portail sont supprimés avec elle : ils ne peuvent plus se connecter.
        DB::transaction(function () use ($organization): void {
            $organization->clientUsers()->get()->each->delete();
            $organization->delete();
        });

        return to_route('cabinet.organizations.index')
            ->with('status', "L'organisation {$organization->name} et ses utilisateurs du portail ont été supprimés.");
    }

    /**
     * Page d'import des organisations depuis un fichier Excel : réservée à qui peut créer des organisations.
     * Elle présente le modèle du fichier (OrganizationImport::COLUMNS) et le rapport du dernier import.
     */
    public function import(Request $request): View
    {
        Gate::authorize('create', Organization::class);

        return view('cabinet.organizations.import', [
            'columns' => OrganizationImport::COLUMNS,
            'exampleRows' => OrganizationImport::EXAMPLE_ROWS,
            'maxRows' => OrganizationImport::MAX_ROWS,
            'importReport' => $request->session()->get('importReport'),
        ]);
    }

    /**
     * Importe les organisations du fichier : les lignes valides sont créées, les autres sont listées dans le rapport.
     */
    public function importOrganization(Request $request): RedirectResponse
    {
        Gate::authorize('create', Organization::class);

        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'Choisissez le fichier à importer.',
            'file.file' => 'Le fichier n\'a pas pu être envoyé.',
            'file.extensions' => 'Le fichier doit être au format .xlsx, .xls ou .csv.',
            'file.max' => 'Le fichier ne doit pas dépasser 5 Mo.',
        ]);

        // La couleur des noms (client permanent) n'est lue qu'en dehors du mode « données seules ».
        config(['excel.imports.read_only' => false]);

        $import = new OrganizationImport($request->user());

        try {
            Excel::import($import, $request->file('file'));
        } catch (SpreadsheetException|NoTypeDetectedException) {
            return back()->withErrors(['file' => 'Le fichier n\'a pas pu être lu : vérifiez qu\'il s\'agit bien d\'un classeur Excel ou d\'un fichier CSV.']);
        }

        $report = $import->report();

        if ($report['error'] !== null) {
            return back()->withErrors(['file' => $report['error']]);
        }

        return to_route('cabinet.organizations.import')->with('importReport', $report);
    }
}
