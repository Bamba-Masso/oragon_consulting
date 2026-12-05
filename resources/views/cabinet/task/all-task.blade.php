<x-layouts.cabinet title="Toutes les tâches">
    <div class="space-y-6">
        <x-flash/>

        <form method="GET" action="{{ route('tasks') }}" class="flex gap-3 w-full">
            <label for="search" class="sr-only">Rechercher</label>
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass text-sm absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                <input
                    type="search"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Rechercher une tâche…"
                    class="block w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-gold-600 focus:outline-none focus:ring-4 focus:ring-gold-500/15 transition"
                >
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-navy-900 hover:bg-slate-50 transition">
                Rechercher
            </button>
        </form>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200/70 overflow-hidden">
            @if ($tasks->isEmpty())
                <div class="px-6 py-16 text-center">
                    <p class="text-sm font-medium text-navy-900">Aucune tâche</p>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $search !== '' ? 'Modifiez votre recherche.' : 'Les tâches qui vous sont confiées apparaîtront ici.' }}
                    </p>
                </div>
            @else
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-2.5">Tâche</th>
                            <th scope="col" class="hidden sm:table-cell px-3 py-2.5">Priorité</th>
                            <th scope="col" class="hidden lg:table-cell px-3 py-2.5">Assignée à</th>
                            <th scope="col" class="hidden lg:table-cell px-3 py-2.5">Dossier</th>
                            <th scope="col" class="hidden md:table-cell px-3 py-2.5">Échéance</th>
                            <th scope="col" class="px-3 py-2.5">Statut</th>
                            <th scope="col" class="px-5 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tasks as $task)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-5 py-3">
                                    <a href="{{ route('folder.tasks.show', $task) }}" class="block font-medium text-navy-900 wrap-break-word hover:text-gold-700 transition">{{ $task->title }}</a>
                                    @if ($task->folder->hasStatus(App\Models\Folder::PENDING))
                                        <p class="text-xs text-slate-400">Dossier pas encore démarré</p>
                                    @endif
                                </td>

                                <td class="hidden sm:table-cell px-3 py-3">
                                    @if ($task->priority)
                                        <x-status-badge :label="$task->priority->label" :color="$task->priority->color" />
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <td class="hidden lg:table-cell px-3 py-3">
                                    @if ($task->assigned_to)
                                        <span class="text-slate-600">{{ $task->assignee->last_name }} {{ $task->assignee->first_name }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <td class="hidden lg:table-cell px-3 py-3">
                                    @if ($task->folder)
                                        <span class="text-slate-600">{{ $task->folder->title }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <td class="hidden md:table-cell px-3 py-3 whitespace-nowrap">
                                    @if ($task->due_date)
                                        <span @class([
                                            'font-semibold text-red-600' => $task->due_date->isPast() && !$task->completed_at,
                                            'text-slate-600' => !($task->due_date->isPast() && !$task->completed_at),
                                        ])>{{ $task->due_date->format('d/m/Y') }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <td class="px-3 py-3">
                                    <x-status-badge :label="$task->status->name" :color="$task->status->color" />
                                </td>

                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-1">
                                        @can('assignTask', $task->folder)
                                            <button
                                                type="button"
                                                data-modal-target="reasign-task-{{ $task->id }}"
                                                data-modal-toggle="reasign-task-{{ $task->id }}"
                                                title="Réassigner"
                                                aria-label="Réassigner la tâche {{ $task->title }}"
                                                class="p-2 rounded-lg text-slate-400 hover:bg-gold-500/10 hover:text-gold-700 transition"
                                            >
                                                <i class="fa-solid fa-user-pen text-sm" aria-hidden="true"></i>
                                            </button>
                                        @endcan
                                        <a
                                            href="{{ route('folder.tasks.show', $task) }}"
                                            title="Voir"
                                            aria-label="Voir la tâche {{ $task->title }}"
                                            class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy-900 transition"
                                        >
                                            <i class="fa-regular fa-eye text-sm" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        {{ $tasks->links() }}
    </div>

    @foreach ($tasks as $task)
        @can('assignTask', $task->folder)
            @php
                $isSubmitted = old('task_id') === $task->id;
                $teamMembers = $task->folder->assignees->mapWithKeys(fn ($member) => [
                    $member->id => $member->pole ? "{$member->full_name} — {$member->pole}" : $member->full_name,
                ]);
            @endphp
            <x-modal-form
                :id="'reasign-task-'.$task->id"
                title="Réassigner la tâche"
                :action="route('cabinet.tasks.reasign', $task)"
                method="PATCH"
                submit-label="Réassigner"
                :auto-open="$isSubmitted && $errors->reasignTask->any()"
            >
                <input type="hidden" name="task_id" value="{{ $task->id }}">

                <p class="text-sm text-slate-500">
                    Tâche : <span class="font-medium text-navy-900">{{ $task->title }}</span>
                </p>

                <x-form.select name="assigned_to" :id="'reasign-task-'.$task->id.'-assigned-to'" label="Personne en charge" :options="$teamMembers"
                    :value="$task->assigned_to" bag="reasignTask" :submitted="$isSubmitted" placeholder="Choisir un membre de l'équipe" required />
            </x-modal-form>
        @endcan
    @endforeach
</x-layouts.cabinet>