<x-layouts.client title="Mes dossiers">
    <div class="space-y-6">

        <x-flash />

        {{-- Recherche seule, sur toute la largeur --}}
        <form method="GET" action="{{ route('client.folders.index') }}" class="flex gap-3 w-full">
            <label for="search" class="sr-only">Rechercher</label>
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass text-sm absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                <input type="search" id="search" name="search" value="{{ $search }}" placeholder="Référence, intitulé, mission, période…"
                    class="block w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-navy-900 hover:bg-slate-50 transition">
                Rechercher
            </button>
        </form>

        {{-- Liste en cartes --}}
        @if ($folders->isEmpty())
            <div class="bg-white rounded-2xl ring-1 ring-slate-200/70 px-6 py-16 text-center">
                <i class="fa-regular fa-folder text-3xl block text-slate-300" aria-hidden="true"></i>
                <p class="mt-3 text-sm font-medium text-navy-900">Aucun dossier</p>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $search !== '' ? 'Modifiez votre recherche.' : 'Les dossiers que le cabinet traite pour votre entreprise apparaîtront ici.' }}
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach ($folders as $folder)
                    <a href="{{ route('client.folders.show', $folder) }}"
                        class="group flex flex-col overflow-hidden bg-white rounded-2xl ring-1 ring-gold-500/50 shadow-md shadow-navy-900/5 hover:ring-gold-500 hover:shadow-lg hover:shadow-navy-900/10 transition focus:outline-none focus:ring-2 focus:ring-gold-500/50">
                        <span class="h-1.5 bg-navy-900" aria-hidden="true"></span>
                        <div class="p-5 flex-1">
                            <div class="flex items-start justify-between gap-3">
                                <p class="font-mono text-xs text-slate-400">{{ $folder->reference }}</p>
                                <x-status-badge :label="$folder->status->name" :color="$folder->status->color" />
                            </div>

                            <p class="mt-2 font-semibold text-gold-700 truncate">{{ $folder->title }}</p>
                            <p class="mt-0.5 text-xs text-slate-500 truncate">{{ $folder->mission_type }}@if ($folder->period) · {{ $folder->period }}@endif</p>

                            <p class="mt-4 inline-flex items-center gap-1.5 text-xs font-medium text-navy-900">
                                <i class="fa-regular fa-file-lines text-sm text-gold-600" aria-hidden="true"></i>
                                {{ $folder->sent_documents_count === 0 ? 'Aucun document' : $folder->sent_documents_count.' '.($folder->sent_documents_count > 1 ? 'documents' : 'document') }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-4 px-5 py-3 border-t border-slate-100 text-xs text-slate-500">
                            <span class="truncate">{{ $folder->manager ? 'Suivi par '.$folder->manager->full_name : 'Interlocuteur à venir' }}</span>
                            <span class="shrink-0">Ouvert le {{ $folder->created_at->format('d/m/Y') }}</span>
                        </div>
                    </a>
                @endforeach
            </div>

            {{ $folders->links() }}
        @endif
    </div>
</x-layouts.client>
