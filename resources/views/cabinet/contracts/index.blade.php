<x-layouts.cabinet title="Contrats">
    <div class="space-y-6">
        <x-flash />

        {{-- Ajout --}}
        @can('create', App\Models\Contract::class)
            <div class="flex justify-end">
                <button type="button" data-modal-target="create-contract-modal" data-modal-toggle="create-contract-modal"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-gold-500/25">
                    <i class="fa-solid fa-plus text-sm text-gold-500" aria-hidden="true"></i>
                    Nouveau contrat
                </button>
            </div>
            @include('cabinet.contracts.create')
        @endcan

        {{-- Recherche et filtre par type --}}
        <form method="GET" action="{{ route('cabinet.contracts.index') }}" class="flex flex-col sm:flex-row gap-3 w-full">
            <label for="search" class="sr-only">Rechercher</label>
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass text-sm absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                <input type="search" id="search" name="search" value="{{ $search }}" placeholder="Code contrat, nom de l'entreprise…"
                    class="block w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
            </div>

            <label for="type" class="sr-only">Type de contrat</label>
            <select id="type" name="type"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
                <option value="">Tous les types</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-navy-900 hover:bg-slate-50 transition">
                Filtrer
            </button>
        </form>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            @if ($contracts->isEmpty())
                <div class="px-6 py-16 text-center">
                    <i class="fa-solid fa-file-signature text-3xl block text-slate-300" aria-hidden="true"></i>
                    <p class="mt-3 text-sm font-medium text-navy-900">Aucun contrat</p>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $search !== '' || $type !== '' ? 'Modifiez votre recherche ou votre filtre.' : 'Les contrats des organisations apparaîtront ici.' }}
                    </p>
                </div>
            @else
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-2.5">Entreprise</th>
                            <th scope="col" class="px-3 py-2.5">Code contrat</th>
                            <th scope="col" class="hidden lg:table-cell px-3 py-2.5">Création</th>
                            <th scope="col" class="hidden md:table-cell px-3 py-2.5">Début</th>
                            <th scope="col" class="hidden sm:table-cell px-3 py-2.5">Type</th>
                            <th scope="col" class="hidden md:table-cell px-3 py-2.5">Échéance</th>
                            <th scope="col" class="px-5 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($contracts as $contract)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-5 py-3">
                                    <a href="{{ route('cabinet.organizations.show', $contract->organization) }}" class="font-medium text-navy-900 wrap-break-word hover:text-gold-700 transition">
                                        {{ $contract->organization->name }}
                                    </a>
                                </td>

                                <td class="px-3 py-3 text-slate-600 whitespace-nowrap">{{ $contract->number }}</td>

                                <td class="hidden lg:table-cell px-3 py-3 text-slate-600 whitespace-nowrap">{{ $contract->created_at?->format('d/m/Y') ?? '—' }}</td>

                                <td class="hidden md:table-cell px-3 py-3 text-slate-600 whitespace-nowrap">{{ $contract->starts_on->format('d/m/Y') }}</td>

                                <td class="hidden sm:table-cell px-3 py-3">
                                    <span @class([
                                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                        'bg-sky-50 text-sky-700' => $contract->type === App\Models\Contract::OPEN_ENDED,
                                        'bg-gold-500/10 text-gold-700' => $contract->type === App\Models\Contract::FIXED_TERM,
                                        'bg-violet-50 text-violet-700' => $contract->type === App\Models\Contract::CONSULTING,
                                    ])>{{ $contract->shortTypeLabel() }}</span>
                                </td>

                                <td class="hidden md:table-cell px-3 py-3 whitespace-nowrap">
                                    @if ($contract->hasEndDate() && $contract->ends_on)
                                        <span @class([
                                            'font-semibold text-red-600' => $contract->hasExpired(),
                                            'text-slate-600' => ! $contract->hasExpired(),
                                        ])>{{ $contract->ends_on->format('d/m/Y') }}</span>
                                    @else
                                        <span class="text-slate-400">Sans échéance</span>
                                    @endif
                                    @if ($contract->terminated_on)
                                        <p class="text-xs text-red-600">Résilié le {{ $contract->terminated_on->format('d/m/Y') }}</p>
                                    @endif
                                </td>

                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('cabinet.organizations.show', $contract->organization) }}"
                                            title="Voir"
                                            aria-label="Voir le contrat {{ $contract->number }} de {{ $contract->organization->name }}"
                                            class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy-900 transition">
                                            <i class="fa-regular fa-eye text-sm" aria-hidden="true"></i>
                                        </a>

                                        @can('update', $contract)
                                            <button type="button" data-modal-target="edit-contract-{{ $contract->id }}" data-modal-toggle="edit-contract-{{ $contract->id }}"
                                                title="Modifier" aria-label="Modifier le contrat {{ $contract->number }}"
                                                class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy-900 transition">
                                                <i class="fa-regular fa-pen-to-square text-sm" aria-hidden="true"></i>
                                            </button>
                                        @endcan

                                        @can('terminate', $contract)
                                            <button type="button" data-modal-target="terminate-contract-{{ $contract->id }}" data-modal-toggle="terminate-contract-{{ $contract->id }}"
                                                title="Résilier" aria-label="Résilier le contrat {{ $contract->number }}"
                                                class="p-2 rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600 transition">
                                                <i class="fa-solid fa-ban text-sm" aria-hidden="true"></i>
                                            </button>
                                        @endcan

                                        @can('delete', $contract)
                                            <button type="button" data-modal-target="delete-contract-{{ $contract->id }}" data-modal-toggle="delete-contract-{{ $contract->id }}"
                                                title="Supprimer" aria-label="Supprimer le contrat {{ $contract->number }}"
                                                class="p-2 rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600 transition">
                                                <i class="fa-regular fa-trash-can text-sm" aria-hidden="true"></i>
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- Modales de modification, de résiliation et de suppression (hors du tableau : une div n'a pas sa place dans un tbody) --}}
                @foreach ($contracts as $contract)
                    @can('update', $contract)
                        @include('cabinet.contracts.edit', ['contract' => $contract])
                    @endcan
                    @can('terminate', $contract)
                        @include('cabinet.contracts.terminate', ['contract' => $contract])
                    @endcan
                    @can('delete', $contract)
                        <x-confirm-modal :id="'delete-contract-'.$contract->id" title="Supprimer le contrat ?"
                            :action="route('cabinet.contracts.destroy', $contract)" method="DELETE" confirm-label="Supprimer">
                            Le contrat {{ $contract->number }} de {{ $contract->organization->name }} sera supprimé avec ses services et ses renouvellements.
                            Le client reste enregistré, sans contrat.
                        </x-confirm-modal>
                    @endcan
                @endforeach
            @endif
        </div>

        {{ $contracts->links() }}
    </div>
</x-layouts.cabinet>
