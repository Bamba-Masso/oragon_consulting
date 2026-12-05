
@php
    $descriptionError = $submitted ? $errors->getBag($bag)->first('description') : null;
@endphp

<x-form.input name="name" :id="$idPrefix.'name'" label="Nom du service" :value="$service?->name" :bag="$bag" :submitted="$submitted"
    maxlength="120" required placeholder="Ex. : Comptabilité" />

<div>
    <label for="{{ $idPrefix }}description" class="block mb-2 text-sm font-medium text-navy-900">Description</label>
    <textarea id="{{ $idPrefix }}description" name="description" rows="3" maxlength="255"
        @class([
            'block w-full rounded-xl border bg-slate-50/50 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-4 transition',
            'border-red-400 focus:border-red-500 focus:ring-red-500/10' => $descriptionError,
            'border-slate-200 focus:border-gold-600 focus:ring-gold-500/15' => ! $descriptionError,
        ])>{{ $submitted ? old('description', $service?->description) : $service?->description }}</textarea>
    @if ($descriptionError)
        <p class="mt-2 text-xs text-red-600">{{ $descriptionError }}</p>
    @else
        <p class="mt-2 text-xs text-slate-400">Facultatif, 255 caractères au plus.</p>
    @endif
</div>
