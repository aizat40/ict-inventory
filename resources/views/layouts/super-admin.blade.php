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
    <nav aria-label="Main">
        <a href="{{ route('super-admin.dashboard') }}" @if(request()->routeIs('super-admin.dashboard')) aria-current="page" @endif title="Dashboard"><flux:icon.squares-2x2 /><span>Dashboard</span></a>
        <a href="{{ route('super-admin.contractors.index') }}" @if(request()->routeIs('super-admin.contractors.*')) aria-current="page" @endif title="Contractors"><flux:icon.building-office-2 /><span>Contractors</span></a>
        <a href="{{ route('super-admin.users.index') }}" @if(request()->routeIs('super-admin.users.*')) aria-current="page" @endif title="Users"><flux:icon.users /><span>Users</span></a>
        <a href="{{ route('super-admin.projects.index') }}" @if(request()->routeIs('super-admin.projects.*')) aria-current="page" @endif title="Projects"><flux:icon.folder /><span>Projects</span></a>
    </nav>
    <form class="rail-end" method="post" action="{{ route('logout') }}">@csrf<button title="Log out" aria-label="Log out"><flux:icon.arrow-left-start-on-rectangle /><span>Log out</span></button></form>
</aside>
<div id="backdrop" hidden></div>
<div id="workspace">
<header>
    <button id="toggle" aria-label="Toggle navigation" aria-controls="sidebar" aria-expanded="true"><flux:icon.bars-3 /></button>
    <div class="crumb">@yield('breadcrumb', 'Workspace') <span>/</span> <strong>@yield('title', 'Dashboard')</strong></div>
    <details class="profile"><summary><span class="avatar">{{ auth()->user()->initials() }}</span><span class="account">{{ auth()->user()->name }}<small>Super Admin</small></span><flux:icon.chevron-down /></summary>
        <div class="popup"><strong>{{ auth()->user()->name }}</strong><small>Super Admin</small><form method="post" action="{{ route('logout') }}">@csrf<button><flux:icon.arrow-left-start-on-rectangle /> Log out</button></form></div>
    </details>
</header>
<main id="main" tabindex="-1">@yield('content')</main>
</div>
@stack('scripts')
</body>
</html>
