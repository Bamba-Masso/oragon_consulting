<x-layouts.cabinet title="Importer des organisations">
    <div class="max-w-5xl mx-auto space-y-6">

        <a href="{{ route('cabinet.organizations.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-navy-900 transition">
            <i class="fa-solid fa-chevron-left text-sm" aria-hidden="true"></i>
            Organisations
        </a>

        <x-flash />

        @if ($importReport)
            @include('cabinet.organizations.partials.import-report', ['report' => $importReport])
        @endif

        {{-- Étapes --}}
        <section class="bg-white rounded-2xl ring-1 ring-slate-200/70 p-6 sm:p-8">
            <h2 class="text-base font-semibold text-navy-900">Comment importer vos organisations</h2>
            <ol class="mt-4 space-y-3 text-sm text-slate-600">
                <li class="flex gap-3">
                    <span class="w-6 h-6 shrink-0 rounded-full bg-navy-900 text-white text-xs font-semibold flex items-center justify-center">1</span>
                    <span>Préparez un fichier Excel (.xlsx, .xls) ou CSV. Seule sa <strong class="font-semibold text-navy-900">première feuille</strong> est lue. Elle contient une ligne d'en-têtes comme dans le tableau ci-dessous ; les lignes de titre au-dessus sont ignorées, comme les colonnes non listées (Ordre, N° contrat, CA déclaré…).</span>
                </li>
                <li class="flex gap-3">
                    <span class="w-6 h-6 shrink-0 rounded-full bg-navy-900 text-white text-xs font-semibold flex items-center justify-center">2</span>
                    <span>Remplissez <strong class="font-semibold text-navy-900">une organisation par ligne</strong>, sous les en-têtes. Surlignez en <span class="rounded bg-[#FFFF00] px-1 text-navy-900">jaune</span> ou en <span class="rounded bg-[#FFC000] px-1 text-navy-900">orange</span> le nom des clients permanents, ou indiquez-le dans la colonne « Type client ». Les colonnes facultatives peuvent rester vides.</span>
                </li>
                <li class="flex gap-3">
                    <span class="w-6 h-6 shrink-0 rounded-full bg-navy-900 text-white text-xs font-semibold flex items-center justify-center">3</span>
                    <span>Choisissez le fichier en bas de cette page, puis cliquez sur « Importer ». Chaque organisation importée reçoit son contrat à la date du jour : <strong class="font-semibold text-navy-900">CDI</strong> pour un client permanent, <strong class="font-semibold text-navy-900">consultance sans date de fin</strong> pour un client occasionnel. Un rapport liste ensuite les lignes écartées.</span>
                </li>
            </ol>
        </section>

        {{-- Colonnes attendues --}}
        {{-- <section class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            <div class="px-6 sm:px-8 pt-6 pb-4">
                <h2 class="text-base font-semibold text-navy-900">Colonnes du fichier</h2>
                <p class="mt-1 text-sm text-slate-500">{{ count($columns) }} colonnes reconnues, dans l'ordre de votre base clients. Les majuscules, les accents et la ponctuation des en-têtes ne comptent pas.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-6 sm:px-8 py-2.5">En-tête</th>
                            <th scope="col" class="px-3 py-2.5">Information</th>
                            <th scope="col" class="px-3 py-2.5">Obligatoire</th>
                            <th scope="col" class="px-6 sm:px-8 py-2.5">Format attendu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($columns as $heading => $column)
                            <tr>
                                <td class="px-6 sm:px-8 py-2.5 whitespace-nowrap"><code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-navy-900">{{ $heading }}</code></td>
                                <td class="px-3 py-2.5 text-slate-700">{{ $column['label'] }}</td>
                                <td class="px-3 py-2.5">
                                    <span @class([
                                        'text-xs font-medium',
                                        'text-gold-700' => $column['required'] !== 'Non',
                                        'text-slate-400' => $column['required'] === 'Non',
                                    ])>{{ $column['required'] }}</span>
                                </td>
                                <td class="px-6 sm:px-8 py-2.5 text-slate-600">{{ $column['format'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section> --}}

        {{-- Exemple de fichier --}}
        <section class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            <div class="px-6 sm:px-8 pt-6 pb-4">
                <h2 class="text-base font-semibold text-navy-900">Exemple de fichier</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Ligne 2 : nom surligné en jaune, client permanent (CDI). Ligne 3 : client occasionnel (consultance). Ligne 4 : client permanent en cessation, importé désactivé.
                    Faites défiler le tableau vers la droite pour voir toutes les colonnes.
                </p>
            </div>
            <div class="overflow-x-auto border-t border-slate-100">
                <table class="text-xs">
                    <thead class="bg-slate-50 text-left font-mono text-slate-600">
                        <tr>
                            <th scope="col" class="px-3 py-2 text-slate-400 font-normal">1</th>
                            @foreach (array_keys($columns) as $heading)
                                <th scope="col" class="px-3 py-2 font-semibold whitespace-nowrap border-l border-slate-100">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($exampleRows as $row)
                            <tr>
                                <th scope="row" class="px-3 py-2 bg-slate-50 text-slate-400 font-mono font-normal">{{ $loop->iteration + 1 }}</th>
                                @foreach (array_keys($columns) as $heading)
                                    <td @class([
                                        'px-3 py-2 whitespace-nowrap text-slate-700 border-l border-slate-100',
                                        'bg-[#FFFF00]' => $loop->first && $row['highlighted'],
                                    ])>{{ $row['values'][$heading] ?? '' }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Bonnes pratiques --}}
        <section class="rounded-2xl bg-gold-500/5 ring-1 ring-gold-500/20 p-6 sm:p-8">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-navy-900">
                <i class="fa-solid fa-circle-info text-gold-600" aria-hidden="true"></i>
                À vérifier avant d'importer
            </h2>
            <ul class="mt-3 space-y-1.5 text-sm text-slate-600 list-disc pl-5">
                <li>Le NCC est obligatoire. Un NCC ou un numéro RCCM déjà enregistré est écarté : le même fichier peut être réimporté sans créer de doublon.</li>
                <li>Un client dont la situation est « Cessation » ou « Fermeture » est importé désactivé.</li>
                <li>Une valeur non reconnue (régime, forme juridique, date, e-mail) est laissée vide et signalée dans le rapport, sans écarter la ligne.</li>
                <li>Les e-mails, adresses, villes et RCCM manquants se complètent ensuite depuis la fiche de l'organisation, comme les services souscrits.</li>
                <li>{{ number_format($maxRows, 0, ',', ' ') }} lignes au plus sont lues par fichier.</li>
            </ul>
        </section>

        {{-- Envoi du fichier --}}
        <form method="POST" action="{{ route('cabinet.organizations.importOrganization') }}" enctype="multipart/form-data"
            class="bg-white rounded-2xl ring-1 ring-slate-200/70 p-6 sm:p-8 space-y-5" novalidate>
            @csrf

            <div>
                <h2 class="text-base font-semibold text-navy-900">Fichier à importer</h2>
                <p class="mt-1 text-sm text-slate-500">Une organisation par ligne, sous la ligne d'en-têtes décrite ci-dessus.</p>
            </div>

            <x-form.input type="file" name="file" label="Fichier" accept=".xlsx,.xls,.csv" hint="Formats acceptés : .xlsx, .xls, .csv ; 5 Mo au plus." required />

            <div class="pt-5 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                <a href="{{ route('cabinet.organizations.index') }}" class="inline-flex justify-center px-5 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 transition">Annuler</a>
                <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-gold-500/25">
                    <i class="fa-solid fa-file-import text-sm text-gold-500" aria-hidden="true"></i>
                    Importer
                </button>
            </div>
        </form>
    </div>
</x-layouts.cabinet>
