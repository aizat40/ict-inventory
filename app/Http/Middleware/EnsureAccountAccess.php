<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $request->routeIs('home', 'logout')) {
            return $next($request);
        }

        if (! $user->canAuthenticate() || $user->role === null) {
            abort(403, 'This account does not have access.');
        }

        $fingerprint = $user->sessionFingerprint();
        $stored = $request->session()->get(User::ACCESS_SESSION_KEY);
        if ($stored !== null && ! hash_equals($stored, $fingerprint)) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login');
        }

        $request->session()->put(User::ACCESS_SESSION_KEY, $fingerprint);

        return $next($request);
    }
}
