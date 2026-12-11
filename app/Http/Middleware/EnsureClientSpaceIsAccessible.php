<?php

namespace App\Http\Middleware;

use App\Models\ClientUser;
use App\Models\Contract;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Déconnecte l'utilisateur du portail dont l'accès a pris fin pendant sa session :
 * compte ou organisation désactivé, contrat arrivé à sa date de fin ou contrat résilié.
 */
class EnsureClientSpaceIsAccessible
{
    /**
     * Message affiché après la déconnexion d'un compte ou d'une organisation désactivé.
     */
    private const DEACTIVATED_MESSAGE = 'Votre accès à l\'espace client a été désactivé. Veuillez contacter le cabinet.';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $clientUser = Auth::guard('client')->user();

        if (! $clientUser instanceof ClientUser || $clientUser->canAccessClientSpace()) {
            return $next($request);
        }

        $message = $clientUser->is_active && $clientUser->organization?->is_active
            ? Contract::ENDED_MESSAGE
            : self::DEACTIVATED_MESSAGE;

        Auth::guard('client')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('client.login')->withErrors(['login' => $message]);
    }
}
