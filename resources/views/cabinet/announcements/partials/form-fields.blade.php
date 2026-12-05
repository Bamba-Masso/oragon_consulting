{{--
    Champs d'une annonce, communs aux modales de création et de modification.
    - $announcement : l'annonce modifiée, ou null à la création ;
    - $bag : sac d'erreurs du formulaire ; $idPrefix : préfixe des identifiants HTML (plusieurs modales sur la page) ;
    - $submitted : false quand l'ancienne saisie appartient à un autre formulaire de la page.
--}}
@php
    $contentError = $submitted ? $errors->getBag($bag)->first('content') : null;
    $isActive = $submitted && session()->hasOldInput() ? (bool) old('is_active') : ($announcement?->is_active ?? true);
@endphp

<x-form.input name="title" :id="$idPrefix.'title'" label="Titre" :value="$announcement?->title" :bag="$bag" :submitted="$submitted"
    maxlength="120" required placeholder="Ex. : Fermeture du cabinet le 24 décembre" />

<div>
    <label for="{{ $idPrefix }}content" class="block mb-2 text-sm font-medium text-navy-900">Texte</label>
    <textarea id="{{ $idPrefix }}content" name="content" rows="3" maxlength="255"
        @class([
            'block w-full rounded-xl border bg-slate-50/50 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-4 transition',
            'border-red-400 focus:border-red-500 focus:ring-red-500/10' => $contentError,
            'border-slate-200 focus:border-gold-600 focus:ring-gold-500/15' => ! $contentError,
        ])>{{ $submitted ? old('content', $announcement?->content) : $announcement?->content }}</textarea>
    @if ($contentError)
        <p class="mt-2 text-xs text-red-600">{{ $contentError }}</p>
    @else
        <p class="mt-2 text-xs text-slate-400">Facultatif, 255 caractères au plus : le bandeau affiche des messages courts.</p>
    @endif
</div>

<x-form.input name="link_url" :id="$idPrefix.'link_url'" type="url" label="Lien" :value="$announcement?->link_url" :bag="$bag" :submitted="$submitted"
    placeholder="https://…" hint="Facultatif : la page ouverte au clic sur l'annonce." />

<label for="{{ $idPrefix }}is_active" class="flex items-center gap-3 text-sm text-slate-700 cursor-pointer">
    <input type="checkbox" id="{{ $idPrefix }}is_active" name="is_active" value="1" @checked($isActive)
        class="w-4 h-4 rounded border-slate-300 text-navy-900 focus:ring-gold-500/30">
    Afficher sur la page d'accueil
</label>
