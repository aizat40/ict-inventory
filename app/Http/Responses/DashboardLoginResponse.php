<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse;

class DashboardLoginResponse implements LoginResponse, TwoFactorLoginResponse, PasskeyLoginResponse
{
    public function __construct(private Responsable $original) {}

    public function toResponse($request)
    {
        $user = $request->user();
        if (! $user->canAuthenticate()) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $request->session()->put(User::ACCESS_SESSION_KEY, $user->sessionFingerprint());
        $dashboard = route('super-admin.dashboard');
        $session = $request->session();
        $intendedPath = parse_url((string) $session->get('url.intended'), PHP_URL_PATH);

        if ($request->user()->can('view-super-admin-dashboard')) {
            $session->put('url.intended', $dashboard);
        } elseif (rtrim((string) $intendedPath, '/') === parse_url($dashboard, PHP_URL_PATH)) {
            $session->forget('url.intended');
        }

        return $this->original->toResponse($request);
    }
}
