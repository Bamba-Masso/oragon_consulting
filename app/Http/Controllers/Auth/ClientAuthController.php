<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ClientUser;
use App\Models\Contract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClientAuthController extends Controller
{
    use ResetsForgottenPasswords, ThrottlesLoginAttempts;

    protected function space(): string
    {
        return 'client';
    }

    public function index(): View
    {
        return view('auth', ['space' => 'client']);
    }

    /**
     * Connecte un utilisateur du portail client (par e-mail ou nom d'utilisateur).
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Saisissez votre e-mail ou votre nom d\'utilisateur.',
            'password.required' => 'Saisissez votre mot de passe.',
        ]);

        $this->ensureLoginIsNotLocked($request, 'client');

        $field = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $isAuthenticated = Auth::guard('client')->attemptWhen(
            [$field => $credentials['login'], 'password' => $credentials['password'], 'is_active' => true],
            fn (ClientUser $clientUser): bool => (bool) $clientUser->organization?->canAccessClientSpace(),
            $request->boolean('remember'),
        );

        if (! $isAuthenticated) {
            $blockedAccountMessage = $this->blockedAccountMessage($field, $credentials);

            if ($blockedAccountMessage !== null) {
                throw ValidationException::withMessages(['login' => $blockedAccountMessage]);
            }

            $this->recordFailedLogin($request, 'client');

            throw ValidationException::withMessages([
                'login' => 'Identifiant ou mot de passe incorrect.',
            ]);
        }

        $this->clearFailedLogins($request, 'client');
        $request->session()->regenerate();

        Auth::guard('client')->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('client.dashboard'));
    }

    /**
     * Bons identifiants, mais compte ou entreprise désactivé, ou contrat terminé : message expliquant le refus.
     * Ne répond qu'avec le bon mot de passe, pour ne pas révéler l'état d'un compte à quelqu'un qui ne le connaît pas.
     *
     * @param  array{login: string, password: string}  $credentials
     */
    private function blockedAccountMessage(string $field, array $credentials): ?string
    {
        $provider = Auth::guard('client')->getProvider();
        $clientUser = $provider->retrieveByCredentials([$field => $credentials['login']]);

        if (! $clientUser instanceof ClientUser || $clientUser->canAccessClientSpace()
            || ! $provider->validateCredentials($clientUser, ['password' => $credentials['password']])) {
            return null;
        }

        return $clientUser->is_active && $clientUser->organization?->is_active
            ? Contract::ENDED_MESSAGE
            : self::BLOCKED_ACCOUNT_MESSAGE;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('client')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
