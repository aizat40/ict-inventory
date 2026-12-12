<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · StockSync IT</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('dashboard/dashboard.css') }}">
    @stack('styles')
    <script src="{{ asset('dashboard/dashboard.js') }}" defer></script>
</head>
<body>
<a href="#main" class="skip">Skip to content</a>
<aside id="sidebar" aria-label="Workspace navigation">
    <img class="brand" src="{{ asset('images/logo.png') }}" alt="StockSync IT">
    <button id="close-menu" aria-label="Close navigation"><flux:icon.x-mark /></button>
    @yield('workspace-identity')
    @yield('workspace-navigation')
    <form class="rail-end" method="post" action="{{ route('logout') }}">@csrf<button title="Log out" aria-label="Log out"><flux:icon.arrow-left-start-on-rectangle /><span>Log out</span></button></form>
</aside>
<div id="backdrop" hidden></div>
<div id="workspace">
<header>
    <button id="toggle" aria-label="Toggle navigation" aria-controls="sidebar" aria-expanded="true"><flux:icon.bars-3 /></button>
    <div class="crumb">@yield('breadcrumb', 'Workspace') <span>/</span> <strong>@yield('title', 'Dashboard')</strong></div>
    @yield('workspace-top')
    <details class="profile"><summary><span class="avatar">{{ auth()->user()->initials() }}</span><span class="account">{{ auth()->user()->name }}<small>@yield('workspace-role', 'Super Admin')</small></span><flux:icon.chevron-down /></summary>
        <div class="popup"><strong>{{ auth()->user()->name }}</strong><small>@yield('workspace-role', 'Super Admin')</small><form method="post" action="{{ route('logout') }}">@csrf<button><flux:icon.arrow-left-start-on-rectangle /> Log out</button></form></div>
    </details>
</header>
<main id="main" tabindex="-1">@yield('content')</main>
</div>
@stack('scripts')
</body>
</html>
