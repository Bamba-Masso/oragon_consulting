<x-layouts.cabinet title="Journal d'audit">
    <div class="space-y-6">

        {{-- Filtres : période, auteur, module et action --}}
        <form method="GET" action="{{ route('cabinet.audit.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 w-full">
            <div>
                <label for="from" class="sr-only">Du</label>
                <input type="date" id="from" name="from" value="{{ $filters['from'] }}" title="Du"
                    class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
            </div>
            <div>
                <label for="to" class="sr-only">Au</label>
                <input type="date" id="to" name="to" value="{{ $filters['to'] }}" title="Au"
                    class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
            </div>

            <label for="causer" class="sr-only">Auteur</label>
            <select id="causer" name="causer"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
                <option value="">Tous les collaborateurs</option>
                @foreach ($collaborators as $id => $name)
                    <option value="{{ $id }}" @selected($filters['causer'] === $id)>{{ $name }}</option>
                @endforeach
            </select>

            <label for="module" class="sr-only">Module</label>
            <select id="module" name="module"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
                <option value="">Tous les modules</option>
                @foreach ($modules as $value => $label)
                    <option value="{{ $value }}" @selected($filters['module'] === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <label for="event" class="sr-only">Action</label>
            <select id="event" name="event"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition">
                <option value="">Toutes les actions</option>
                @foreach ($events as $value => $label)
                    <option value="{{ $value }}" @selected($filters['event'] === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-navy-900 hover:bg-slate-50 transition">
                Filtrer
            </button>
        </form>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            @if ($entries->isEmpty())
                <div class="px-6 py-16 text-center">
                    <i class="fa-regular fa-clock text-3xl block text-slate-300" aria-hidden="true"></i>
                    <p class="mt-3 text-sm font-medium text-navy-900">Aucune action enregistrée</p>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ array_filter($filters) !== [] ? 'Modifiez vos filtres.' : 'Les actions effectuées sur la plateforme apparaîtront ici.' }}
                    </p>
                </div>
            @else
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-2.5">Date</th>
                            <th scope="col" class="px-3 py-2.5">Auteur</th>
                            <th scope="col" class="hidden md:table-cell px-3 py-2.5">Module</th>
                            <th scope="col" class="px-3 py-2.5">Action</th>
                            <th scope="col" class="hidden sm:table-cell px-5 py-2.5">Élément</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($entries as $entry)
                            <tr class="align-top hover:bg-slate-50/60 transition">
                                <td class="px-5 py-3 text-slate-600 whitespace-nowrap">{{ $entry['date']->format('d/m/Y H:i') }}</td>

                                <td class="px-3 py-3">
                                    @if ($entry['author'])
                                        <span class="font-medium text-navy-900">{{ $entry['author'] }}</span>
                                        @if ($entry['isClientAuthor'])
                                            <span class="ml-1 inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">Client</span>
                                        @endif
                                    @elseif ($entry['event'] === 'failed_login')
                                        <span class="text-slate-400">Inconnu</span>
                                    @else
                                        <span class="text-slate-400">Système</span>
                                    @endif
                                </td>

                                <td class="hidden md:table-cell px-3 py-3 text-slate-600">{{ $entry['module'] }}</td>

                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span @class([
                                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                        'bg-emerald-50 text-emerald-700' => in_array($entry['event'], ['created', 'restored', 'login'], true),
                                        'bg-sky-50 text-sky-700' => $entry['event'] === 'updated',
                                        'bg-red-50 text-red-700' => in_array($entry['event'], ['deleted', 'failed_login'], true),
                                        'bg-slate-100 text-slate-600' => ! in_array($entry['event'], ['created', 'restored', 'login', 'updated', 'deleted', 'failed_login'], true),
                                    ])>{{ $entry['eventLabel'] }}</span>
                                </td>

                                <td class="hidden sm:table-cell px-5 py-3">
                                    @if ($entry['subject'])
                                        <p class="font-medium text-navy-900 wrap-break-word">{{ $entry['subject'] }}</p>
                                    @endif
                                    @if ($entry['event'] === 'failed_login' && $entry['login'])
                                        <p class="text-xs text-slate-500">Identifiant saisi : {{ $entry['login'] }}</p>
                                    @endif
                                    @if ($entry['ip'])
                                        <p class="text-xs text-slate-400">Adresse IP : {{ $entry['ip'] }}</p>
                                    @endif

                                    @if ($entry['changes'] !== [])
                                        <ul class="mt-1 space-y-0.5 text-xs text-slate-600">
                                            @foreach ($entry['changes'] as $change)
                                                <li class="wrap-break-word">
                                                    <span class="font-medium text-slate-700">{{ $change['label'] }} :</span>
                                                    @if ($change['old'] !== null)
                                                        <span class="text-slate-400 line-through">{{ $change['old'] }}</span>
                                                        <i class="fa-solid fa-arrow-right text-[10px] text-slate-400 mx-0.5" aria-hidden="true"></i>
                                                        <span class="sr-only">devient</span>
                                                    @endif
                                                    <span>{{ $change['new'] }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        {{ $entries->links() }}
    </div>
</x-layouts.cabinet>
