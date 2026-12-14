<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectContractorDashboard
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->can('view-contractor-dashboard')) {
            return to_route('contractor.dashboard');
        }

        if ($request->user()?->can('view-user-dashboard')) {
            return to_route('user.dashboard');
        }

        return $next($request);
    }
}
