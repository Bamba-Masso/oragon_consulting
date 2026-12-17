<x-layouts.cabinet title="Clients">
    <div class="space-y-6">

        <x-flash />

        {{-- Ajout --}}
        @can('create', App\Models\Organization::class)
            <div class="flex justify-end">
                <button type="button" data-modal-target="create-organization-modal" data-modal-toggle="create-organization-modal"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-gold-500/25">
                    <i class="fa-solid fa-plus text-sm text-gold-500" aria-hidden="true"></i>
                    Nouveau client
                </button>
            </div>
            @include('cabinet.organizations.create')
        @endcan

        {{-- Recherche et filtre, sur toute la largeur --}}
        <form method="GET" action="{{ route('cabinet.organizations.index') }}" class="flex flex-col sm:flex-row gap-3 w-full">
            <label for="search" class="sr-only">Rechercher</label>
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass text-sm absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                <input type="search" id="search" name="search" value="{{ $search }}" placeholder="Raison sociale, RCCM, NCC, e-mail, ville…"
                    class="block w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
            </div>

            <label for="status" class="sr-only">Statut</label>
            <select id="status" name="status"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
                <option value="">Tous les statuts</option>
                @foreach ($statusFilters as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-navy-900 hover:bg-slate-50 transition">
                Filtrer
            </button>
        </form>

        {{-- Liste en cartes --}}
        <div>
            @if ($organizations->isEmpty())
                <div class="bg-white rounded-2xl ring-1 ring-slate-200/70 px-6 py-16 text-center">
                    <i class="fa-regular fa-building text-3xl block text-slate-300" aria-hidden="true"></i>
                    <p class="mt-3 text-sm font-medium text-navy-900">Aucune organisation</p>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $search !== '' || $status !== '' ? 'Modifiez votre recherche ou vos filtres.' : 'Les organisations clientes apparaîtront ici.' }}
                    </p>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-3">
                    @foreach ($organizations as $organization)
                        @php
                            $details = implode(' · ', array_filter([$organization->legal_form, $organization->city]));
                            $initials = mb_strtoupper(mb_substr(trim($organization->name), 0, 2));
                        @endphp
                        <a href="{{ route('cabinet.organizations.show', $organization) }}"
                            class="group flex flex-col overflow-hidden bg-white rounded-2xl ring-1 ring-gold-500/50 shadow-md shadow-navy-900/5 hover:ring-gold-500 hover:shadow-lg hover:shadow-navy-900/10 transition focus:outline-none focus:ring-2 focus:ring-gold-500/50">
                            <span class="h-1.5 bg-navy-900" aria-hidden="true"></span>
                            <div class="p-4 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="w-12 h-12 shrink-0 flex items-center justify-center rounded-xl bg-slate-50 text-sm font-bold text-navy-900 ring-1 ring-slate-100" aria-hidden="true">
                                            {{ $initials }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-gold-700 truncate" title="{{ $organization->name }}">{{ $organization->name }}</p>
                                            @if ($details !== '')
                                                <p class="text-sm text-slate-600 truncate">{{ $details }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <x-organization-status :active="$organization->is_active" />
                                </div>

                                <div class="mt-4 space-y-1 text-sm">
                                    <p class="text-slate-600 truncate" title="{{ $organization->email }}">{{ $organization->email ?: '—' }}</p>
                                    <p class="text-slate-500 truncate">{{ $organization->phone ?: '—' }}</p>
                                    <p class="text-xs text-slate-400 truncate">RCCM {{ $organization->registration_number ?: '—' }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-4 px-4 py-2.5 border-t border-slate-100 text-xs text-slate-500">
                                <span><strong class="font-semibold text-navy-900">{{ $organization->client_users_count }}</strong> {{ $organization->client_users_count > 1 ? 'utilisateurs' : 'utilisateur' }}</span>
                                <span><strong class="font-semibold text-navy-900">{{ $organization->folders_count }}</strong> {{ $organization->folders_count > 1 ? 'dossiers' : 'dossier' }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($organizations->hasPages())
                    <nav class="flex items-center justify-between gap-4 pt-6 text-sm" aria-label="Pagination">
                        <p class="text-slate-500">Page {{ $organizations->currentPage() }} sur {{ $organizations->lastPage() }}</p>
                        <div class="flex gap-2">
                            @if ($organizations->onFirstPage())
                                <span class="px-3 py-1.5 rounded-lg border border-slate-100 text-slate-300">Précédente</span>
                            @else
                                <a href="{{ $organizations->previousPageUrl() }}" rel="prev" class="px-3 py-1.5 rounded-lg border border-slate-200 text-navy-900 hover:bg-slate-50 transition">Précédente</a>
                            @endif
                            @if ($organizations->hasMorePages())
                                <a href="{{ $organizations->nextPageUrl() }}" rel="next" class="px-3 py-1.5 rounded-lg border border-slate-200 text-navy-900 hover:bg-slate-50 transition">Suivante</a>
                            @else
                                <span class="px-3 py-1.5 rounded-lg border border-slate-100 text-slate-300">Suivante</span>
                            @endif
                        </div>
                    </nav>
                @endif
            @endif
        </div>
    </div>
</x-layouts.cabinet>
