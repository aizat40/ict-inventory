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
        $session = $request->session();
        if ($user->can('view-super-admin-dashboard')) {
            $session->put('url.intended', route('super-admin.dashboard'));
        } elseif ($user->can('view-contractor-dashboard')) {
            $session->put('url.intended', route('contractor.dashboard'));
        } elseif (!$this->allowsRegularIntendedUrl($session->get('url.intended'))) {
            $session->forget('url.intended');
        }

        return $this->original->toResponse($request);
    }

    private function allowsRegularIntendedUrl(mixed $url): bool
    {
        if (!is_string($url) || $url === '') {
            return false;
        }

        $parts = parse_url($url);
        $home = parse_url(route('home'));
        if ($parts === false || (isset($parts['host']) && (
            strcasecmp($parts['host'], $home['host'] ?? '') !== 0
            || ($parts['port'] ?? null) !== ($home['port'] ?? null)
            || ($parts['scheme'] ?? null) !== ($home['scheme'] ?? null)
        ))) {
            return false;
        }

        $path = rawurldecode($parts['path'] ?? '/');
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')
            || str_contains($path, '\\') || preg_match('#(?:^|/)\.{1,2}(?:/|$)#', $path)
            || isset($parts['user']) || (isset($parts['scheme']) && !isset($parts['host']))) {
            return false;
        }

        foreach (['super-admin.dashboard', 'contractor.dashboard'] as $workspace) {
            $prefix = dirname((string) parse_url(route($workspace), PHP_URL_PATH));
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return false;
            }
        }

        return true;
    }
}
