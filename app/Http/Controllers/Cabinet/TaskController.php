<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Notifications\ActivityNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Task::class);

        $search = $request->string('search')->trim()->toString();

        $tasks = Task::query()
            ->where('assigned_to', $request->user()->id)
            ->whereHas('folder')
            ->with(['status', 'priority', 'folder.status'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereAny(['title', 'description'], 'like', "%{$search}%")
                ->orWhereHas('folder', fn (Builder $query) => $query->whereAny(['reference', 'title'], 'like', "%{$search}%"))
                ->orWhereRelation('folder.organization', 'name', 'like', "%{$search}%")))
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('cabinet.task.index', [
            'tasks' => $tasks,
            'search' => $search,
        ]);
    }

    public function allTasks(Request $request): View
    {
        Gate::authorize('viewAll', Task::class);
        $search = $request->string('search')->trim()->toString();
        $tasks = Task::query()
            ->with(['status', 'priority', 'folder.status', 'folder.assignees', 'assignee'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereAny(['title', 'description'], 'like', "%{$search}%")

            ))
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('cabinet.task.all-task', [
            'tasks' => $tasks,
            'search' => $search,
        ]);

    }

    /**
     * Détail d'une tâche : informations, checklist et commentaires.
     */
    public function show(Task $task): View
    {
        Gate::authorize('view', $task);

        $task->load([
            'folder.organization',
            'folder.status',
            'status',
            'priority',
            'assignee',
            'checklistItems',
            'comments' => fn ($query) => $query->with('author')->latest(),
        ]);

        // Les droits sur chaque commentaire passent par sa tâche : inutile de la recharger.
        $task->comments->each->setRelation('task', $task);

        return view('cabinet.task.show', ['task' => $task]);
    }

    /**
     * Réassigne la tâche à un membre de l'équipe du dossier (modale de la page « Toutes les tâches »).
     */
    public function reasign(Request $request, Task $task): RedirectResponse
    {
        if ($task->folder === null) {
            abort(404);
        }

        Gate::authorize('assignTask', $task->folder);

        $request->validateWithBag('reasignTask', [
            'assigned_to' => ['required', 'uuid', Rule::in($task->folder->assignees()->pluck('users.id')->all())],
        ], [
            'assigned_to.required' => 'Choisissez la personne en charge.',
            'assigned_to.in' => 'Choisissez un membre de l\'équipe du dossier.',
        ]);

        $task->assigned_to = $request->input('assigned_to');
        $task->updated_by = $request->user()->id;
        $task->save();

        if ($task->wasChanged('assigned_to') && $task->assigned_to !== $request->user()->id) {
            ActivityNotification::sendTo(
                [$task->assignee],
                "{$request->user()->full_name} vous a assigné la tâche « {$task->title} » du dossier {$task->folder->reference}.",
                route('folder.tasks.show', $task),
                $request->user(),
            );
        }

        return back()->with('status', "La tâche « {$task->title} » a été réassignée à {$task->assignee->full_name}.");
    }
}
