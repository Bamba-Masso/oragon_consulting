{{-- Rapport du dernier import : organisations créées, lignes écartées et avertissements. --}}
<section class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden" aria-labelledby="import-report-title">
    <div class="px-6 sm:px-8 py-6">
        <h2 id="import-report-title" class="flex items-center gap-2 text-base font-semibold text-navy-900">
            <i class="fa-solid fa-clipboard-check text-gold-600" aria-hidden="true"></i>
            Résultat de l'import
        </h2>
        <dl class="mt-4 grid grid-cols-2 sm:grid-cols-5 gap-3 text-sm">
            @foreach ([
                'Créées' => $report['created'],
                'Permanents (CDI)' => $report['permanent'],
                'Occasionnels (consultance)' => $report['occasional'],
                'Désactivées' => $report['inactive'],
                'Lignes écartées' => count($report['rejected']),
            ] as $label => $count)
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <dt class="text-xs text-slate-500">{{ $label }}</dt>
                    <dd class="mt-1 text-lg font-semibold text-navy-900">{{ $count }}</dd>
                </div>
            @endforeach
        </dl>
        @if ($report['created'] > 0)
            <a href="{{ route('cabinet.organizations.index') }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-navy-900 hover:text-gold-700 transition">
                Voir les organisations
                <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
            </a>
        @endif
    </div>

    @if ($report['rejected'] !== [])
        <div class="border-t border-slate-100">
            <h3 class="px-6 sm:px-8 pt-4 pb-2 text-sm font-semibold text-red-700">Lignes écartées</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-6 sm:px-8 py-2.5 w-20">Ligne</th>
                            <th scope="col" class="px-3 py-2.5">Nom</th>
                            <th scope="col" class="px-6 sm:px-8 py-2.5">Motif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($report['rejected'] as $rejectedRow)
                            <tr>
                                <td class="px-6 sm:px-8 py-2.5 font-mono text-slate-500">{{ $rejectedRow['line'] }}</td>
                                <td class="px-3 py-2.5 font-medium text-navy-900">{{ $rejectedRow['name'] }}</td>
                                <td class="px-6 sm:px-8 py-2.5 text-slate-600">{{ implode(' ', $rejectedRow['reasons']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($report['warnings'] !== [])
        <div class="border-t border-slate-100">
            <h3 class="px-6 sm:px-8 pt-4 pb-1 text-sm font-semibold text-gold-700">Avertissements</h3>
            <p class="px-6 sm:px-8 pb-2 text-xs text-slate-500">Ces organisations ont été créées ; les valeurs signalées sont à compléter depuis leur fiche.</p>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-6 sm:px-8 py-2.5 w-20">Ligne</th>
                            <th scope="col" class="px-3 py-2.5">Nom</th>
                            <th scope="col" class="px-6 sm:px-8 py-2.5">Avertissement</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($report['warnings'] as $warning)
                            <tr>
                                <td class="px-6 sm:px-8 py-2.5 font-mono text-slate-500">{{ $warning['line'] }}</td>
                                <td class="px-3 py-2.5 font-medium text-navy-900">{{ $warning['name'] }}</td>
                                <td class="px-6 sm:px-8 py-2.5 text-slate-600">{{ $warning['message'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</section>
