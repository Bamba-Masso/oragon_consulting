<x-layouts.client title="Tableau de bord">
    @php
        $tileClass = 'group flex items-center gap-4 bg-white rounded-2xl ring-1 ring-slate-200/70 p-5 hover:ring-gold-500/60 hover:shadow-md hover:shadow-navy-900/5 transition focus:outline-none focus:ring-2 focus:ring-gold-500/50';
        $iconClass = 'w-11 h-11 shrink-0 flex items-center justify-center rounded-xl';
    @endphp

    <div class="space-y-6">

        {{-- Accueil --}}
        <section class="rounded-2xl bg-linear-to-r from-navy-900 to-navy-800 px-6 py-6 sm:px-8 text-white">
            <p class="text-xs text-white/60">{{ ucfirst(now()->locale('fr')->translatedFormat('l j F Y')) }}</p>
            <h2 class="mt-1 text-xl sm:text-2xl font-bold tracking-tight">
                Bonjour {{ $clientUser->first_name ?: $clientUser->username }}
            </h2>
            <p class="mt-1 text-sm text-white/70">
                @if ($clientUser->organization)
                    Retrouvez ici le suivi des dossiers de {{ $clientUser->organization->name }}.
                @else
                    Retrouvez ici le suivi de vos dossiers.
                @endif
            </p>
        </section>

        {{-- Chiffres clés --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @if ($activeFoldersCount !== null)
                <a href="{{ route('client.folders.index') }}" class="{{ $tileClass }}">
                    <span class="{{ $iconClass }} bg-navy-900/5 text-navy-900">
                        <i class="fa-regular fa-folder text-base" aria-hidden="true"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-2xl font-bold text-navy-900">{{ $activeFoldersCount }}</span>
                        <span class="block text-sm text-slate-500">{{ $activeFoldersCount > 1 ? 'Dossiers en cours' : 'Dossier en cours' }}</span>
                    </span>
                </a>
            @endif

            @if ($openRequestsCount !== null)
                <a href="{{ route('client.document-requests.index') }}" class="{{ $tileClass }}">
                    <span @class([$iconClass, 'bg-gold-500/15 text-gold-700' => $openRequestsCount > 0, 'bg-navy-900/5 text-navy-900' => $openRequestsCount === 0])>
                        <i class="fa-solid fa-inbox text-base" aria-hidden="true"></i>
                    </span>
                    <span class="min-w-0">
                        <span @class(['block text-2xl font-bold', 'text-gold-700' => $openRequestsCount > 0, 'text-navy-900' => $openRequestsCount === 0])>{{ $openRequestsCount }}</span>
                        <span class="block text-sm text-slate-500">{{ $openRequestsCount > 1 ? 'Demandes de pièces en cours' : 'Demande de pièces en cours' }}</span>
                    </span>
                </a>
            @endif

            @if ($documentsCount !== null)
                <a href="{{ route('client.documents.index') }}" class="{{ $tileClass }}">
                    <span class="{{ $iconClass }} bg-emerald-50 text-emerald-700">
                        <i class="fa-regular fa-file-lines text-base" aria-hidden="true"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-2xl font-bold text-navy-900">{{ $documentsCount }}</span>
                        <span class="block text-sm text-slate-500">{{ $documentsCount > 1 ? 'Documents reçus' : 'Document reçu' }}</span>
                        @if ($recentDocumentsCount > 0)
                            <span class="block text-xs font-medium text-emerald-700">dont {{ $recentDocumentsCount }} ces {{ $recentDocumentsDays }} derniers jours</span>
                        @endif
                    </span>
                </a>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- Pièces à fournir --}}
            @if ($openRequests !== null)
                <section class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
                    <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-slate-100">
                        <h3 class="font-semibold text-navy-900">Pièces demandées par le cabinet</h3>
                        <a href="{{ route('client.document-requests.index') }}" class="shrink-0 text-xs font-medium text-gold-700 hover:text-gold-600 transition">Tout voir</a>
                    </div>

                    @forelse ($openRequests as $documentRequest)
                        <div class="flex items-center gap-3 px-6 py-3 border-b border-slate-100 last:border-b-0">
                            <div class="min-w-0 flex-1">
                                @can('view', $documentRequest)
                                    <a href="{{ route('client.document-requests.show', $documentRequest) }}" class="block text-sm font-medium text-navy-900 truncate hover:text-gold-700 transition">{{ $documentRequest->title }}</a>
                                @else
                                    <p class="text-sm font-medium text-navy-900 truncate">{{ $documentRequest->title }}</p>
                                @endcan
                                <p class="text-xs text-slate-500 truncate">
                                    {{ $documentRequest->folder->reference }} · demandée le {{ $documentRequest->created_at->format('d/m/Y') }}
                                </p>
                            </div>
                            <x-status-badge :label="$documentRequest->status->name" :color="$documentRequest->status->color" />
                        </div>
                    @empty
                        <p class="px-6 py-10 text-center text-sm text-slate-500">Aucune pièce à fournir pour le moment.</p>
                    @endforelse
                </section>
            @endif

            {{-- Derniers documents reçus --}}
            @if ($latestDocuments !== null)
                <section class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
                    <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-slate-100">
                        <h3 class="font-semibold text-navy-900">Derniers documents reçus</h3>
                        <a href="{{ route('client.documents.index') }}" class="shrink-0 text-xs font-medium text-gold-700 hover:text-gold-600 transition">Tout voir</a>
                    </div>

                    @forelse ($latestDocuments as $document)
                        <div class="flex items-center gap-3 px-6 py-3 border-b border-slate-100 last:border-b-0">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-navy-900 truncate">{{ $document->name }}</p>
                                <p class="text-xs text-slate-500 truncate">
                                    {{ $document->folder->reference }} · reçu le {{ $document->published_at?->format('d/m/Y') }}
                                </p>
                            </div>
                            @can('download', $document)
                                <a href="{{ route('client.documents.download', $document) }}" title="Télécharger" aria-label="Télécharger {{ $document->name }}"
                                    class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy-900 transition">
                                    <i class="fa-solid fa-download text-sm" aria-hidden="true"></i>
                                </a>
                            @endcan
                        </div>
                    @empty
                        <p class="px-6 py-10 text-center text-sm text-slate-500">Aucun document reçu pour le moment.</p>
                    @endforelse
                </section>
            @endif
        </div>
    </div>
</x-layouts.client>
