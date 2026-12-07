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
                    <h2 class="text-lg font-bold uppercase leading-tight wrap-break-word">{{ $organization->name }}</h2>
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
                        <dd class="mt-1 font-medium text-navy-900 wrap-break-word">{{ $value ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>

            {{-- Informations fiscales --}}
            <div class="px-6 sm:px-8 py-6 border-t border-slate-100">
                <h3 class="text-sm font-semibold text-navy-900">Informations fiscales</h3>
                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                    @foreach ([
                        'Régime d\'imposition' => $organization->taxRegimeLabel(),
                        'Centre des impôts (CDI)' => $organization->tax_office,
                        'Numéro télédéclarant (NTD)' => $organization->teledeclarant_number,
                        'Poste comptable' => $organization->accounting_post,
                        'Activité' => $organization->activity,
                        'Code activité' => $organization->activity_code,
                        'Début d\'activité' => $organization->activity_started_on?->format('d/m/Y'),
                        'Dernière déclaration' => $organization->last_declaration_on?->format('d/m/Y'),
                    ] as $label => $value)
                        <div class="min-w-0">
                            <dt class="text-xs text-slate-400">{{ $label }}</dt>
                            <dd class="mt-1 font-medium text-navy-900 wrap-break-word">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <p class="px-6 sm:px-8 py-3 border-t border-slate-100 bg-slate-50/60 text-xs text-slate-500">
                Ces informations sont tenues à jour par le cabinet. Pour les modifier, contactez votre interlocuteur.
            </p>
        </section>

        {{-- Contrat avec le cabinet et services souscrits --}}
        @php
            $contract = $organization->contract;
        @endphp
        <section class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            <header class="px-6 sm:px-8 py-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-base font-semibold text-navy-900">Contrat avec le cabinet</h3>
                @if ($contract)
                    <span @class([
                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                        'bg-red-50 text-red-700' => $contract->isClosed(),
                        'bg-emerald-50 text-emerald-700' => ! $contract->isClosed(),
                    ])>{{ $contract->statusLabel() }}</span>
                @endif
            </header>

            @if ($contract)
                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 px-6 sm:px-8 py-5 text-sm border-b border-slate-100">
                    <div>
                        <dt class="text-xs text-slate-400">Code contrat</dt>
                        <dd class="mt-1 font-semibold text-navy-900">{{ $contract->number }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Type</dt>
                        <dd class="mt-1 font-medium text-navy-900">{{ $contract->typeLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Début</dt>
                        <dd class="mt-1 font-medium text-navy-900">{{ $contract->starts_on->format('d/m/Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">{{ $contract->terminated_on ? 'Résiliation' : 'Fin' }}</dt>
                        <dd class="mt-1 font-medium text-navy-900">{{ ($contract->terminated_on ?? $contract->ends_on)?->format('d/m/Y') ?? '—' }}</dd>
                    </div>
                </dl>

                <h4 class="px-6 sm:px-8 pt-5 pb-2 text-xs font-medium uppercase tracking-wider text-slate-500">Services souscrits</h4>
                @forelse ($contract->contractServices as $contractService)
                    <div class="flex items-center gap-3 px-6 sm:px-8 py-3 border-b border-slate-100 last:border-b-0">
                        <div class="min-w-0 flex-1">
                            <p @class(['font-medium wrap-break-word', 'text-navy-900' => $contractService->isActive(), 'text-slate-400' => ! $contractService->isActive()])>{{ $contractService->service->name }}</p>
                            <p class="text-xs text-slate-500">
                                Depuis le {{ $contractService->starts_on->format('d/m/Y') }}
                                @if (! $contractService->isActive()) · arrêté le {{ $contractService->ends_on->format('d/m/Y') }}@endif
                            </p>
                        </div>
                        @if ($contractService->isActive())
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">En cours</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">Arrêté</span>
                        @endif
                    </div>
                @empty
                    <p class="px-6 sm:px-8 pb-6 text-sm text-slate-500">Aucun service souscrit pour le moment.</p>
                @endforelse
            @else
                <p class="px-6 sm:px-8 py-8 text-center text-sm text-slate-500">Aucun contrat enregistré pour le moment.</p>
            @endif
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
