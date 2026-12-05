<x-layouts.client title="Pièces demandées">
    <div class="space-y-6">

        <x-flash />

        {{-- Recherche seule, sur toute la largeur --}}
        <form method="GET" action="{{ route('client.document-requests.index') }}" class="flex gap-3 w-full">
            <label for="search" class="sr-only">Rechercher</label>
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass text-sm absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                <input type="search" id="search" name="search" value="{{ $search }}" placeholder="Référence, objet, dossier…"
                    class="block w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-navy-900 hover:bg-slate-50 transition">
                Rechercher
            </button>
        </form>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            @if ($documentRequests->isEmpty())
                <div class="px-6 py-16 text-center">
                    <p class="text-sm font-medium text-navy-900">Aucune demande de pièces</p>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $search !== '' ? 'Modifiez votre recherche.' : 'Les pièces demandées par le cabinet apparaîtront ici.' }}
                    </p>
                </div>
            @else
                <table class="w-full table-fixed text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-2.5">Demande</th>
                            <th scope="col" class="hidden md:table-cell w-32 px-3 py-2.5">Reçue le</th>
                            <th scope="col" class="w-36 px-3 py-2.5">Statut</th>
                            <th scope="col" class="w-24 px-5 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($documentRequests as $documentRequest)
                            {{-- Une demande rejetée reste dans la liste, sans accès à son détail --}}
                            @php
                                $canOpen = auth('client')->user()->can('view', $documentRequest);
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-5 py-3">
                                    @if ($canOpen)
                                        <a href="{{ route('client.document-requests.show', $documentRequest) }}" class="block font-medium text-navy-900 truncate hover:text-gold-700 transition">{{ $documentRequest->title }}</a>
                                    @else
                                        <p class="font-medium text-slate-500 truncate">{{ $documentRequest->title }}</p>
                                    @endif
                                    <p class="text-xs text-slate-500 truncate">
                                        <span class="font-mono">{{ $documentRequest->reference }}</span> · {{ $documentRequest->folder->reference }}
                                    </p>
                                </td>
                                <td class="hidden md:table-cell px-3 py-3 text-slate-600">{{ $documentRequest->created_at->format('d/m/Y') }}</td>
                                <td class="px-3 py-3">
                                    <x-status-badge :label="$documentRequest->status->name" :color="$documentRequest->status->color" />
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end">
                                        @if ($canOpen)
                                            <a href="{{ route('client.document-requests.show', $documentRequest) }}" title="Voir" aria-label="Voir la demande {{ $documentRequest->reference }}"
                                                class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy-900 transition">
                                                <i class="fa-regular fa-eye text-sm" aria-hidden="true"></i>
                                            </a>
                                        @else
                                            <span class="p-2 text-slate-300">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        {{ $documentRequests->links() }}
    </div>
</x-layouts.client>
