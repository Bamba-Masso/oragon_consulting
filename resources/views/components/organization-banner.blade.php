{{--
    Bandeau d'en-tête d'une organisation (identité, contact, adresse, identifiants),
    commun à la fiche du cabinet et à la rubrique « Mon entreprise » de l'espace client.
--}}
@props(['organization'])
@php
    $initials = collect(preg_split('/[\s\-]+/u', $organization->name))
        ->filter(fn (string $word): bool => mb_strlen($word) > 2)
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->join('') ?: mb_strtoupper(mb_substr($organization->name, 0, 2));
@endphp

<div class="bg-linear-to-r from-navy-900 to-navy-800 px-6 py-6 sm:px-8 text-white">
    <div class="flex flex-col xl:flex-row xl:items-center gap-6 xl:gap-10">
        {{-- Identité --}}
        <div class="flex items-center gap-4 min-w-0 xl:w-72 shrink-0">
            <span class="w-16 h-16 shrink-0 flex items-center justify-center rounded-full bg-white text-lg font-bold text-navy-900 shadow-lg shadow-black/20">
                {{ $initials }}
            </span>
            <div class="min-w-0">
                <h2 class="text-lg font-bold uppercase leading-tight break-words">{{ $organization->name }}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="rounded-md bg-white/15 px-2 py-0.5 text-xs font-semibold">{{ $organization->legal_form }}</span>
                    <x-organization-status :active="$organization->is_active" />
                </div>
            </div>
        </div>

        {{-- Informations --}}
        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-5 flex-1 text-sm">
            <div class="flex items-start gap-3 min-w-0">
                <span class="w-11 h-11 shrink-0 flex items-center justify-center rounded-xl bg-white/10">
                    <i class="fa-solid fa-phone text-base" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-white/60">Contact</dt>
                    <dd class="mt-1 font-semibold">{{ $organization->phone ?: '—' }}</dd>
                    <dd class="text-white/70 break-all">{{ $organization->email }}</dd>
                </div>
            </div>

            <div class="flex items-start gap-3 min-w-0">
                <span class="w-11 h-11 shrink-0 flex items-center justify-center rounded-xl bg-white/10">
                    <i class="fa-solid fa-location-dot text-base" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-white/60">Adresse</dt>
                    <dd class="mt-1 font-semibold">{{ $organization->city ?: '—' }}</dd>
                    <dd class="text-white/70">{{ $organization->address }}</dd>
                </div>
            </div>

            <div class="flex items-start gap-3 min-w-0">
                <span class="w-11 h-11 shrink-0 flex items-center justify-center rounded-xl bg-white/10">
                    <i class="fa-regular fa-id-card text-base" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-white/60">Identifiants</dt>
                    <dd class="mt-1 font-semibold break-all">RCCM {{ $organization->registration_number ?: '—' }}</dd>
                    <dd class="text-white/70 break-all">NCC {{ $organization->tax_number ?: '—' }}</dd>
                </div>
            </div>
        </dl>
    </div>
</div>
