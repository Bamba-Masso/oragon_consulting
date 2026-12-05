<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Profil du collaborateur connecté : consultation, coordonnées, mot de passe et signature.
 * L'e-mail et le nom d'utilisateur servent d'identifiants : seul l'administrateur les modifie.
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('cabinet.profile', [
            'user' => $request->user(User::GUARD),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('profile', [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
        ], [
            'first_name.required' => 'Saisissez votre prénom.',
            'last_name.required' => 'Saisissez votre nom.',
            '*.max' => 'Ce champ est trop long.',
        ]);

        $request->user(User::GUARD)->update($validated);

        return to_route('cabinet.profile')->with('status', 'Vos informations ont été enregistrées.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password:'.User::GUARD],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ], [
            'current_password.required' => 'Saisissez votre mot de passe actuel.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.required' => 'Saisissez un nouveau mot de passe.',
            'password.confirmed' => 'La confirmation ne correspond pas au nouveau mot de passe.',
            'password.different' => 'Le nouveau mot de passe doit être différent de l\'actuel.',
            'password.min' => 'Le mot de passe doit contenir au moins :min caractères.',
        ]);

        $request->user(User::GUARD)->update(['password' => $validated['password']]);

        return to_route('cabinet.profile')->with('status', 'Votre mot de passe a été modifié.');
    }

    /**
     * Image de la signature du collaborateur connecté, servie depuis le disque privé.
     */
    public function signature(Request $request): StreamedResponse
    {
        $signaturePath = $request->user(User::GUARD)->signature_path;

        abort_unless($signaturePath !== null && Storage::disk(User::SIGNATURE_DISK)->exists($signaturePath), 404);

        return Storage::disk(User::SIGNATURE_DISK)->response($signaturePath, null, ['Cache-Control' => 'private, no-store']);
    }

    /**
     * Dépose ou remplace la signature. L'ancien fichier n'est supprimé qu'une fois le nouveau enregistré.
     */
    public function updateSignature(Request $request): RedirectResponse
    {
        $request->validateWithBag('signature', [
            'signature' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ], [
            'signature.required' => 'Choisissez l\'image de votre signature.',
            'signature.image' => 'La signature doit être une image.',
            'signature.mimes' => 'La signature doit être au format PNG ou JPG.',
            'signature.max' => 'L\'image de la signature ne doit pas dépasser 2 Mo.',
        ]);

        $user = $request->user(User::GUARD);
        $previousSignaturePath = $user->signature_path;

        $user->forceFill([
            'signature_path' => $request->file('signature')->store(User::SIGNATURE_DIRECTORY, User::SIGNATURE_DISK),
        ])->save();

        if ($previousSignaturePath !== null) {
            Storage::disk(User::SIGNATURE_DISK)->delete($previousSignaturePath);
        }

        return to_route('cabinet.profile')->with('status', 'Votre signature a été enregistrée.');
    }

    public function destroySignature(Request $request): RedirectResponse
    {
        $user = $request->user(User::GUARD);

        if ($user->signature_path !== null) {
            Storage::disk(User::SIGNATURE_DISK)->delete($user->signature_path);

            $user->forceFill(['signature_path' => null])->save();
        }

        return to_route('cabinet.profile')->with('status', 'Votre signature a été supprimée.');
    }
}
