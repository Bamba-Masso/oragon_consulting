<x-layouts.cabinet :title="$organization->name">
    @php
        $initialsOf = fn (string $name): string => collect(preg_split('/[\s\-]+/u', $name))
            ->filter(fn (string $word): bool => mb_strlen($word) > 2)
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->join('') ?: mb_strtoupper(mb_substr($name, 0, 2));
    @endphp

    <div class="max-w-6xl mx-auto space-y-6">

        {{-- Retour et actions --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <a href="{{ route('cabinet.organizations.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-navy-900 transition">
                <i class="fa-solid fa-chevron-left text-sm" aria-hidden="true"></i>
                Clients
            </a>

            <div class="flex flex-wrap gap-2">
                @can('update', $organization)
                    <a href="{{ route('cabinet.organizations.edit', $organization) }}"
                        class="inline-flex items-center px-4 py-2 rounded-xl bg-navy-900 hover:bg-navy-800 text-sm font-medium text-white transition">
                        Modifier
                    </a>
                @endcan

                @canany(['lock', 'unlock'], $organization)
                    <button type="button" data-modal-target="activation-organization-modal" data-modal-toggle="activation-organization-modal"
                        class="inline-flex items-center px-4 py-2 rounded-xl border border-slate-200 bg-white text-sm font-medium text-navy-900 hover:bg-slate-50 transition">
                        {{ $organization->is_active ? 'Désactiver' : 'Réactiver' }}
                    </button>
                @endcanany

                @can('delete', $organization)
                    <button type="button" data-modal-target="delete-organization-modal" data-modal-toggle="delete-organization-modal"
                        class="inline-flex items-center px-4 py-2 rounded-xl border border-red-100 bg-white text-sm font-medium text-red-600 hover:bg-red-50 transition">
                        Supprimer
                    </button>
                @endcan
            </div>
        </div>

        <x-flash />

        {{-- En-tête de l'organisation --}}
        <section class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            <x-organization-banner :organization="$organization" />

            {{-- Chiffres clés --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-slate-100">
                @foreach ([
                    ['Dossiers', $folders->count() + $hiddenFoldersCount, 'bg-sky-50 text-sky-700', 'fa-regular fa-folder'],
                    ['Utilisateurs du portail', $organization->clientUsers->count(), 'bg-emerald-50 text-emerald-700', 'fa-solid fa-users'],
                ] as [$label, $value, $tint, $icon])
                    <div class="flex items-center gap-4 px-6 sm:px-8 py-5">
                        <span class="w-12 h-12 shrink-0 flex items-center justify-center rounded-xl {{ $tint }}">
                            <i class="{{ $icon }} text-lg" aria-hidden="true"></i>
                        </span>
                        <div>
                            <p class="text-xl font-bold text-navy-900">{{ $value }}</p>
                            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ $label }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Contrat et informations fiscales --}}
        @php
            $contract = $organization->contract;
            $taxDetails = [
                'Régime' => $organization->taxRegimeLabel(),
                'Centre des impôts (CDI)' => $organization->tax_office,
                'Numéro télédéclarant (NTD)' => $organization->teledeclarant_number,
                'Poste comptable' => $organization->accounting_post,
                'Activité' => $organization->activity,
                'Code activité' => $organization->activity_code,
                'Début d\'activité' => $organization->activity_started_on?->format('d/m/Y'),
                'Dernière déclaration' => $organization->last_declaration_on?->format('d/m/Y'),
            ];
        @endphp
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
            <section class="lg:col-span-3 bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
                <header class="px-6 py-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <h3 class="text-base font-semibold text-navy-900">Contrat</h3>
                        @if ($contract)
                            <span @class([
                                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                'bg-red-50 text-red-700' => $contract->isClosed(),
                                'bg-emerald-50 text-emerald-700' => ! $contract->isClosed(),
                            ])>{{ $contract->statusLabel() }}</span>
                        @endif
                    </div>
                    @if ($contract)
                        @can('update', $contract)
                            <div class="flex flex-wrap gap-2">
                                @if ($contract->canBeRenewed())
                                    <button type="button" data-modal-target="renew-contract-modal" data-modal-toggle="renew-contract-modal"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-navy-900 hover:bg-slate-50 transition">
                                        <i class="fa-solid fa-rotate text-xs text-gold-600" aria-hidden="true"></i>
                                        Renouveler
                                    </button>
                                @endif
                                <button type="button" data-modal-target="add-contract-service-modal" data-modal-toggle="add-contract-service-modal"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-navy-900 hover:bg-slate-50 transition">
                                    <i class="fa-solid fa-plus text-xs text-gold-600" aria-hidden="true"></i>
                                    Ajouter un service
                                </button>
                            </div>
                        @endcan
                    @endif
                </header>

                @if ($contract)
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 px-6 py-5 text-sm border-b border-slate-100">
                        <div>
                            <dt class="text-xs text-slate-400">Code contrat</dt>
                            <dd class="mt-1 font-semibold text-navy-900">{{ $contract->number }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Type</dt>
                            <dd class="mt-1 font-medium text-navy-900">{{ $contract->shortTypeLabel() }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Début</dt>
                            <dd class="mt-1 font-medium text-navy-900">{{ $contract->starts_on->format('d/m/Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">{{ $contract->terminated_on ? 'Résiliation' : 'Fin' }}</dt>
                            <dd class="mt-1 font-medium text-navy-900">{{ ($contract->terminated_on ?? $contract->ends_on)?->format('d/m/Y') ?? '—' }}</dd>
                        </div>
                    </dl>

                    @if ($contract->isClosed())
                        <p class="px-6 py-3 bg-red-50/60 border-b border-red-100 text-xs text-red-700">Le contrat a pris fin : les utilisateurs de l'organisation ne peuvent plus se connecter.</p>
                    @endif

                    {{-- Services souscrits --}}
                    @forelse ($contract->contractServices as $contractService)
                        <div class="flex items-center gap-3 px-6 py-3 border-b border-slate-100 last:border-b-0">
                            <div class="min-w-0 flex-1">
                                <p @class(['font-medium truncate', 'text-navy-900' => $contractService->isActive(), 'text-slate-400' => ! $contractService->isActive()])>{{ $contractService->service->name }}</p>
                                <p class="text-xs text-slate-500">
                                    Depuis le {{ $contractService->starts_on->format('d/m/Y') }}
                                    @if (! $contractService->isActive()) · arrêté le {{ $contractService->ends_on->format('d/m/Y') }}@endif
                                </p>
                            </div>
                            @if ($contractService->isActive())
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">En cours</span>
                                @can('update', $contract)
                                    <button type="button" data-modal-target="end-contract-service-{{ $contractService->id }}" data-modal-toggle="end-contract-service-{{ $contractService->id }}"
                                        class="text-xs font-medium text-slate-500 hover:text-red-600 transition">
                                        Arrêter
                                    </button>
                                @endcan
                            @else
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">Arrêté</span>
                            @endif
                        </div>
                    @empty
                        <p class="px-6 py-8 text-center text-sm text-slate-500">Aucun service souscrit pour le moment.</p>
                    @endforelse

                    {{-- Historique des renouvellements --}}
                    @if ($contract->renewals->isNotEmpty())
                        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                            <h4 class="text-xs font-medium uppercase tracking-wider text-slate-500">Renouvellements</h4>
                            <ul class="mt-2 space-y-1.5 text-sm">
                                @foreach ($contract->renewals as $renewal)
                                    <li class="flex flex-wrap items-baseline gap-x-2 text-slate-600">
                                        <span class="font-medium text-navy-900">{{ $renewal->summary() }}</span>
                                        <span class="text-xs text-slate-400">
                                            le {{ $renewal->created_at->format('d/m/Y') }}@if ($renewal->renewer) par {{ $renewal->renewer->full_name }}@endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @else
                    <div class="px-6 py-8 text-center">
                        <p class="text-sm text-slate-500">Aucun contrat enregistré pour ce client.</p>
                        @can('create', App\Models\Contract::class)
                            <a href="{{ route('cabinet.contracts.index', ['organization' => $organization->id]) }}"
                                class="mt-4 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-gold-500/25">
                                <i class="fa-solid fa-plus text-sm text-gold-500" aria-hidden="true"></i>
                                Créer le contrat
                            </a>
                        @endcan
                    </div>
                @endif
            </section>

            <section class="lg:col-span-2 bg-white rounded-2xl ring-1 ring-slate-200/70 p-6">
                <h3 class="text-base font-semibold text-navy-900">Informations fiscales</h3>
                <dl class="mt-4 space-y-3 text-sm">
                    @foreach ($taxDetails as $label => $value)
                        <div class="flex justify-between gap-3 min-w-0">
                            <dt class="text-slate-500 shrink-0">{{ $label }}</dt>
                            <dd class="text-navy-900 text-right break-words min-w-0">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>

        {{-- Cachet déposé par l'organisation depuis l'espace client --}}
        @if ($organization->stamp_path)
            <section class="bg-white rounded-2xl ring-1 ring-slate-200/70 px-6 sm:px-8 py-5 flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="sm:w-48 h-28 shrink-0 flex items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-2">
                    <img src="{{ route('cabinet.organizations.stamp', $organization) }}" alt="Cachet de {{ $organization->name }}" class="max-h-full max-w-full object-contain">
                </div>
                <div>
                    <h3 class="text-base font-semibold text-navy-900">Cachet de l'entreprise</h3>
                    <p class="mt-1 text-sm text-slate-500">Déposé par l'organisation depuis son espace client.</p>
                </div>
            </section>
        @endif

        {{-- Utilisateurs du portail --}}
        <section class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            <header class="px-6 sm:px-8 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-base font-semibold text-navy-900">Utilisateurs du portail</h3>
                    <p class="mt-1 text-sm text-slate-500">Personnes de l'organisation qui accèdent à l'espace client.</p>
                </div>
                <p class="text-sm text-slate-500 whitespace-nowrap">
                    <span class="font-semibold text-navy-900">{{ $organization->clientUsers->where('is_active', true)->count() }} / {{ $organization->max_client_users }}</span>
                    accès actifs
                </p>
            </header>

            @if ($organization->clientUsers->isEmpty())
                <p class="px-6 sm:px-8 py-10 text-center text-sm text-slate-500">Aucun utilisateur rattaché pour le moment.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-6 sm:px-8 py-2.5">Nom</th>
                                <th scope="col" class="hidden md:table-cell px-4 py-2.5">Fonction</th>
                                <th scope="col" class="hidden lg:table-cell px-4 py-2.5">Téléphone</th>
                                <th scope="col" class="hidden sm:table-cell px-4 py-2.5">Dernière connexion</th>
                                <th scope="col" class="px-6 sm:px-8 py-2.5 text-right">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($organization->clientUsers as $clientUser)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="px-6 sm:px-8 py-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="w-9 h-9 shrink-0 flex items-center justify-center rounded-full bg-navy-900 text-xs font-semibold text-gold-500">
                                                {{ $initialsOf($clientUser->full_name) }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="font-medium text-navy-900 truncate">{{ $clientUser->full_name }}</p>
                                                <p class="text-xs text-slate-500 truncate">{{ $clientUser->email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="hidden md:table-cell px-4 py-3 text-slate-600">{{ $clientUser->job_title ?: '—' }}</td>
                                    <td class="hidden lg:table-cell px-4 py-3 text-slate-600 whitespace-nowrap">{{ $clientUser->phone ?: '—' }}</td>
                                    <td class="hidden sm:table-cell px-4 py-3 text-slate-600 whitespace-nowrap">
                                        {{ $clientUser->last_login_at?->format('d/m/Y à H:i') ?? 'Jamais connecté' }}
                                    </td>
                                    <td class="px-6 sm:px-8 py-3 text-right">
                                        <x-organization-status :active="$clientUser->is_active" active-label="Actif" inactive-label="Désactivé" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Dossiers --}}
        <section class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            <header class="px-6 sm:px-8 py-5 border-b border-slate-100">
                <h3 class="text-base font-semibold text-navy-900">Dossiers</h3>
                @if ($hiddenFoldersCount > 0)
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $hiddenFoldersCount }} autre(s) dossier(s) ne vous sont pas affectés.
                    </p>
                @endif
            </header>

            @forelse ($folders as $folder)
                <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4 px-6 sm:px-8 py-4 border-b border-slate-100 last:border-b-0">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('cabinet.folders.show', $folder) }}" class="block font-medium text-navy-900 truncate hover:text-gold-700 transition">{{ $folder->title }}</a>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $folder->reference }} · {{ $folder->mission_type }}@if ($folder->period) · {{ $folder->period }}@endif
                            @if ($folder->manager) · {{ $folder->manager->full_name }}@endif
                        </p>
                    </div>
                    @if ($folder->due_date)
                        <p class="text-xs text-slate-400 whitespace-nowrap">Échéance {{ $folder->due_date->format('d/m/Y') }}</p>
                    @endif
                    <span class="inline-flex self-start sm:self-auto items-center rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                        style="color: {{ $folder->status->color }}; background-color: {{ $folder->status->color }}1a">
                        {{ $folder->status->name }}
                    </span>
                </div>
            @empty
                <p class="px-6 sm:px-8 py-10 text-center text-sm text-slate-500">Aucun dossier à afficher.</p>
            @endforelse
        </section>
    </div>

    {{-- Confirmations --}}
    @canany(['lock', 'unlock'], $organization)
        <x-confirm-modal
            id="activation-organization-modal"
            :title="$organization->is_active ? 'Désactiver l\'organisation ?' : 'Réactiver l\'organisation ?'"
            :action="route('cabinet.organizations.activation', $organization)"
            method="PATCH"
            :confirm-label="$organization->is_active ? 'Désactiver' : 'Réactiver'"
            :variant="$organization->is_active ? 'danger' : 'success'"
        >
            @if ($organization->is_active)
                Les utilisateurs de <strong class="font-semibold text-navy-900">{{ $organization->name }}</strong> ne pourront plus se connecter à l'espace client.
                Vous pourrez la réactiver à tout moment.
            @else
                Les utilisateurs actifs de <strong class="font-semibold text-navy-900">{{ $organization->name }}</strong> pourront de nouveau se connecter à l'espace client.
            @endif
        </x-confirm-modal>
    @endcanany

    @can('delete', $organization)
        <x-confirm-modal
            id="delete-organization-modal"
            title="Supprimer l'organisation ?"
            :action="route('cabinet.organizations.destroy', $organization)"
            method="DELETE"
            confirm-label="Supprimer"
        >
            <strong class="font-semibold text-navy-900">{{ $organization->name }}</strong> sera retirée de la liste des organisations,
            avec ses utilisateurs du portail, qui ne pourront plus se connecter.
            Une organisation qui a des dossiers ne peut pas être supprimée : désactivez-la plutôt.
        </x-confirm-modal>
    @endcan

    {{-- Renouvellement du contrat --}}
    @if ($organization->contract?->canBeRenewed())
        @can('update', $organization->contract)
            <x-modal-form id="renew-contract-modal" title="Renouveler le contrat" max-width="max-w-lg" submit-label="Renouveler"
                :action="route('cabinet.organizations.contract.renewals.store', $organization)"
                :auto-open="$errors->renewContract->any()">
                <p class="text-sm text-slate-500">
                    Contrat <span class="font-medium text-navy-900">{{ $organization->contract->number }}</span> :
                    {{ $organization->contract->shortTypeLabel() }}
                    @if ($organization->contract->ends_on)
                        {{ $organization->contract->hasExpired() ? 'terminé le' : 'jusqu\'au' }} {{ $organization->contract->ends_on->format('d/m/Y') }}.
                    @else
                        sans date de fin.
                    @endif
                    Le code contrat reste le même.
                </p>
                <x-form.select name="type" id="renew-contract-type" label="Nouveau type" :options="App\Models\Contract::TYPES" :value="App\Models\Contract::FIXED_TERM" bag="renewContract" required />
                <x-form.input type="date" name="ends_on" id="renew-contract-ends-on" label="Nouvelle date de fin" bag="renewContract" hint="Obligatoire pour un CDD, facultative pour une consultance." />
            </x-modal-form>
        @endcan
    @endif

    {{-- Services du contrat --}}
    @if ($organization->contract)
        @can('update', $organization->contract)
            @php
                $activeServiceIds = $organization->contract->contractServices->filter->isActive()->pluck('service_id');
                $availableServices = $services->except($activeServiceIds->all());
            @endphp
            <x-modal-form id="add-contract-service-modal" title="Ajouter un service au contrat" max-width="max-w-lg" submit-label="Ajouter"
                :action="route('cabinet.organizations.contract-services.store', $organization)"
                :auto-open="$errors->addContractService->any()">
                @if ($availableServices->isEmpty())
                    <p class="text-sm text-slate-500">
                        Tous les services du catalogue sont déjà en cours sur ce contrat, ou le catalogue est vide.
                        @can('viewAny', App\Models\Service::class)
                            <a href="{{ route('cabinet.services.index') }}" class="font-medium text-gold-700 hover:text-gold-600">Gérer les services</a>
                        @endcan
                    </p>
                @else
                    <x-form.select name="service_id" id="add-service-id" label="Service" :options="$availableServices" placeholder="Choisir…" bag="addContractService" required />
                    <x-form.input type="date" name="starts_on" id="add-service-starts-on" label="Date de début" :value="today()->format('Y-m-d')" bag="addContractService" required />
                @endif
            </x-modal-form>

            @foreach ($organization->contract->contractServices->filter->isActive() as $contractService)
                <x-confirm-modal :id="'end-contract-service-'.$contractService->id" title="Arrêter le service ?"
                    :action="route('cabinet.organizations.contract-services.end', [$organization, $contractService])" method="PATCH" confirm-label="Arrêter">
                    Le service « {{ $contractService->service->name }} » sera arrêté à la date d'aujourd'hui. Il restera visible dans l'historique du contrat.
                </x-confirm-modal>
            @endforeach
        @endcan
    @endif
</x-layouts.cabinet>
