<x-layouts.client title="Mon entreprise">
    @php
        $initials = collect(preg_split('/[\s\-]+/u', $organization->name))
            ->filter(fn (string $word): bool => mb_strlen($word) > 2)
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->join('') ?: mb_strtoupper(mb_substr($organization->name, 0, 2));
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">

        <x-flash />

        <section class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            {{-- Identité --}}
            <div class="bg-linear-to-r from-navy-900 to-navy-800 px-6 py-5 sm:px-8 text-white flex items-center gap-4">
                <span class="w-14 h-14 shrink-0 flex items-center justify-center rounded-full bg-white text-base font-bold text-navy-900 shadow-lg shadow-black/20">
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

            {{-- Informations (gérées par le cabinet) --}}
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4 px-6 sm:px-8 py-6 text-sm">
                @foreach ([
                    'Téléphone' => $organization->phone,
                    'E-mail' => $organization->email,
                    'Ville' => $organization->city,
                    'Adresse' => $organization->address,
                    'Numéro RCCM' => $organization->registration_number,
                    'Numéro de compte contribuable (NCC)' => $organization->tax_number,
                ] as $label => $value)
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">{{ $label }}</dt>
                        <dd class="mt-1 font-medium text-navy-900 break-words">{{ $value ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>

            <p class="px-6 sm:px-8 py-3 border-t border-slate-100 bg-slate-50/60 text-xs text-slate-500">
                Ces informations sont tenues à jour par le cabinet. Pour les modifier, contactez votre interlocuteur.
            </p>
        </section>

        <x-image-upload
            name="stamp"
            title="Cachet de l'entreprise"
            description="Le cachet est apposé sur les documents de l'entreprise. Tous les utilisateurs de l'entreprise peuvent le déposer ou le remplacer."
            :image-url="$organization->stamp_path ? route('client.organization.stamp') : null"
            :upload-action="route('client.organization.stamp.update')"
            :delete-action="route('client.organization.stamp.destroy')" />
    </div>
</x-layouts.client>
