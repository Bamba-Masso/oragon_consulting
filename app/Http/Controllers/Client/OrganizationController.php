<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ClientUser;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rubrique « Mon entreprise » : informations de l'organisation (gérées par le cabinet)
 * et cachet, que tout utilisateur de l'entreprise peut déposer, remplacer ou supprimer.
 */
class OrganizationController extends Controller
{
    public function show(Request $request): View
    {
        return view('client.organization', [
            'organization' => $this->organizationOf($request)->load([
                'contract.contractServices' => fn ($query) => $query->with('service')->orderBy('starts_on'),
            ]),
        ]);
    }

    /**
     * Image du cachet, servie depuis le disque privé.
     */
    public function stamp(Request $request): StreamedResponse
    {
        $stampPath = $this->organizationOf($request)->stamp_path;

        abort_unless($stampPath !== null && Storage::disk(Organization::STAMP_DISK)->exists($stampPath), 404);

        return Storage::disk(Organization::STAMP_DISK)->response($stampPath, null, ['Cache-Control' => 'private, no-store']);
    }

    /**
     * Dépose ou remplace le cachet. L'ancien fichier n'est supprimé qu'une fois le nouveau enregistré.
     */
    public function updateStamp(Request $request): RedirectResponse
    {
        $request->validateWithBag('stamp', [
            'stamp' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ], [
            'stamp.required' => 'Choisissez l\'image du cachet.',
            'stamp.image' => 'Le cachet doit être une image.',
            'stamp.mimes' => 'Le cachet doit être au format PNG ou JPG.',
            'stamp.max' => 'L\'image du cachet ne doit pas dépasser 2 Mo.',
        ]);

        $organization = $this->organizationOf($request);
        $previousStampPath = $organization->stamp_path;

        $organization->stamp_path = $request->file('stamp')->store(Organization::STAMP_DIRECTORY, Organization::STAMP_DISK);
        $organization->save();

        if ($previousStampPath !== null) {
            Storage::disk(Organization::STAMP_DISK)->delete($previousStampPath);
        }

        return to_route('client.organization')->with('status', 'Le cachet de l\'entreprise a été enregistré.');
    }

    public function destroyStamp(Request $request): RedirectResponse
    {
        $organization = $this->organizationOf($request);

        if ($organization->stamp_path !== null) {
            Storage::disk(Organization::STAMP_DISK)->delete($organization->stamp_path);

            $organization->stamp_path = null;
            $organization->save();
        }

        return to_route('client.organization')->with('status', 'Le cachet de l\'entreprise a été supprimé.');
    }

    private function organizationOf(Request $request): Organization
    {
        return $request->user(ClientUser::GUARD)->organization;
    }
}
