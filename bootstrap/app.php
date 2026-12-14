<?php

use App\Http\Middleware\AuthorizeContractors;
use App\Http\Middleware\EnsureAccountAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EnsureAccountAccess::class]);
        $middleware->redirectUsersTo(fn (Request $request) => match (true) {
            $request->user()?->can('view-contractor-dashboard') => route('contractor.dashboard'),
            $request->user()?->can('view-user-dashboard') => route('user.dashboard'),
            default => route('dashboard'),
        });
        $middleware->prependToPriorityList(SubstituteBindings::class, AuthorizeContractors::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
