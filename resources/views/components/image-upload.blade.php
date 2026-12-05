{{--
    Dépôt d'une image (cachet, signature) : aperçu, dépôt ou remplacement, suppression confirmée dans une modale.
    - name : nom du champ fichier, et sac d'erreurs de validation ;
    - imageUrl : adresse de l'image déposée, null s'il n'y en a pas ;
    - uploadAction / deleteAction : routes PUT et DELETE.
--}}
@props([
    'name',
    'title',
    'description' => null,
    'imageUrl' => null,
    'uploadAction',
    'deleteAction',
])
@php
    $error = $errors->getBag($name)->first($name);
    $deleteModalId = 'delete-'.$name.'-modal';
@endphp

<section {{ $attributes->class('bg-white rounded-2xl ring-1 ring-slate-200/70 p-6 sm:p-8') }}>
    <header class="mb-6">
        <h3 class="text-base font-semibold text-navy-900">{{ $title }}</h3>
        @if ($description)
            <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
        @endif
    </header>

    <div class="flex flex-col sm:flex-row gap-6">
        {{-- Aperçu --}}
        <div class="sm:w-56 h-40 shrink-0 flex items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3">
            @if ($imageUrl)
                <img src="{{ $imageUrl }}" alt="{{ $title }}" class="max-h-full max-w-full object-contain">
            @else
                <p class="text-xs text-slate-400 text-center">Aucune image déposée</p>
            @endif
        </div>

        {{-- Dépôt --}}
        <div class="flex-1 min-w-0 space-y-4">
            <form method="POST" action="{{ $uploadAction }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                @method('PUT')

                <label for="{{ $name }}" class="block text-sm font-medium text-navy-900">
                    {{ $imageUrl ? 'Remplacer l\'image' : 'Déposer une image' }}
                </label>
                <input type="file" id="{{ $name }}" name="{{ $name }}" accept="image/png,image/jpeg" required
                    @if ($error) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
                    @class([
                        'block w-full rounded-xl border bg-slate-50/50 text-sm text-slate-700 file:mr-3 file:border-0 file:bg-navy-900 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-white hover:file:bg-navy-800 focus:outline-none focus:ring-4 transition',
                        'border-red-400 focus:ring-red-500/10' => $error,
                        'border-slate-200 focus:ring-gold-500/15' => ! $error,
                    ])>
                @if ($error)
                    <p id="{{ $name }}-error" class="text-xs text-red-600">{{ $error }}</p>
                @else
                    <p class="text-xs text-slate-400">PNG ou JPG, 2 Mo maximum. Un PNG à fond transparent donne un rendu plus propre sur les documents.</p>
                @endif

                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-gold-500/25">
                        Enregistrer
                    </button>
                    @if ($imageUrl)
                        <button type="button" data-modal-target="{{ $deleteModalId }}" data-modal-toggle="{{ $deleteModalId }}"
                            class="inline-flex items-center px-5 py-2.5 rounded-xl border border-red-100 bg-white text-sm font-medium text-red-600 hover:bg-red-50 transition">
                            Supprimer
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</section>

@if ($imageUrl)
    <x-confirm-modal :id="$deleteModalId" :title="'Supprimer l\'image ?'" :action="$deleteAction" method="DELETE" confirm-label="Supprimer">
        L'image « {{ $title }} » sera supprimée. Vous pourrez en déposer une nouvelle à tout moment.
    </x-confirm-modal>
@endif
