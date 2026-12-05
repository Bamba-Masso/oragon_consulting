<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Annonces du bandeau défilant de la page d'accueil : création, modification, affichage / masquage et suppression.
 * Les formulaires sont des modales de la liste.
 */
class AnnouncementController extends Controller
{
    /**
     * Statuts proposés dans le filtre de la liste.
     *
     * @var array<string, string>
     */
    private const STATUS_FILTERS = ['active' => 'Actives', 'inactive' => 'Désactivées'];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Announcement::class);

        $status = $request->string('status')->toString();

        return view('cabinet.announcements.index', [
            'announcements' => Announcement::query()
                ->with('creator')
                ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
                ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'status' => $status,
            'statusFilters' => self::STATUS_FILTERS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Announcement::class);

        $announcement = new Announcement($request->validateWithBag('storeAnnouncement', $this->rules(), $this->messages()));
        $announcement->is_active = $request->boolean('is_active');
        $announcement->created_by = $request->user()->id;
        $announcement->updated_by = $request->user()->id;
        $announcement->save();

        return to_route('cabinet.announcements.index')
            ->with('status', "L'annonce « {$announcement->title} » a été créée.");
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        Gate::authorize('update', $announcement);

        $announcement->fill($request->validateWithBag('updateAnnouncement', $this->rules(), $this->messages()));
        $announcement->is_active = $request->boolean('is_active');
        $announcement->updated_by = $request->user()->id;
        $announcement->save();

        return to_route('cabinet.announcements.index')
            ->with('status', "L'annonce « {$announcement->title} » a été mise à jour.");
    }

    /**
     * Affiche ou masque l'annonce sur la page d'accueil.
     */
    public function toggleActivation(Request $request, Announcement $announcement): RedirectResponse
    {
        Gate::authorize('update', $announcement);

        $announcement->is_active = ! $announcement->is_active;
        $announcement->updated_by = $request->user()->id;
        $announcement->save();

        return to_route('cabinet.announcements.index')->with('status', $announcement->is_active
            ? "L'annonce « {$announcement->title} » est affichée sur la page d'accueil."
            : "L'annonce « {$announcement->title} » est masquée de la page d'accueil.");
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('delete', $announcement);

        $announcement->delete();

        return to_route('cabinet.announcements.index')
            ->with('status', "L'annonce « {$announcement->title} » a été supprimée.");
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'content' => ['nullable', 'string', 'max:255'],
            'link_url' => ['nullable', 'url:http,https', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'title.required' => 'Saisissez le titre de l\'annonce.',
            'title.max' => 'Le titre ne doit pas dépasser :max caractères.',
            'content.max' => 'Le texte ne doit pas dépasser :max caractères.',
            'link_url.url' => 'Saisissez une adresse web complète, commençant par http:// ou https://.',
            'link_url.max' => 'L\'adresse ne doit pas dépasser :max caractères.',
        ];
    }
}
