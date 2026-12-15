@extends('layouts.admin-workspace')

@section('workspace-navigation')
    <nav aria-label="Main">
        <a href="{{ route('super-admin.dashboard') }}" @if(request()->routeIs('super-admin.dashboard')) aria-current="page" @endif title="Dashboard"><flux:icon.squares-2x2 /><span>Dashboard</span></a>
        <a href="{{ route('super-admin.contractors.index') }}" @if(request()->routeIs('super-admin.contractors.*')) aria-current="page" @endif title="Contractors"><flux:icon.building-office-2 /><span>Contractors</span></a>
        <a href="{{ route('super-admin.users.index') }}" @if(request()->routeIs('super-admin.users.*')) aria-current="page" @endif title="Users"><flux:icon.users /><span>Users</span></a>
        <a href="{{ route('super-admin.projects.index') }}" @if(request()->routeIs('super-admin.projects.*')) aria-current="page" @endif title="Projects"><flux:icon.folder /><span>Projects</span></a>
        <a href="{{ route('super-admin.devices.index') }}" @if(request()->routeIs('super-admin.devices.*')) aria-current="page" @endif title="Inventory"><flux:icon.computer-desktop /><span>Inventory</span></a>
        <a href="{{ route('assets.scanner') }}" @if(request()->routeIs('assets.scanner')) aria-current="page" @endif title="Scan QR Code" aria-label="Scan QR Code"><flux:icon.qr-code /><span>Scan QR Code</span></a>
        <a href="{{ route('super-admin.project-access.index') }}" @if(request()->routeIs('super-admin.project-access.*')) aria-current="page" @endif title="Project Access"><flux:icon.key /><span>Project Access</span></a>
    </nav>
@endsection
