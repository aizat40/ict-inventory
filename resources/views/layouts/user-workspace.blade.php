@extends('layouts.admin-workspace')
@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/contractor-workspace.css') }}">
@endpush
@section('workspace-role', 'User')

@section('workspace-identity')
    <div class="contractor-sidebar-identity"><strong>User Workspace</strong></div>
@endsection

@section('workspace-navigation')
    <nav aria-label="Main">
        <a href="{{ route('user.dashboard') }}" @if (request()->routeIs('user.dashboard')) aria-current="page" @endif title="Dashboard"  aria-label="Dashboard"><flux:icon.squares-2x2 /><span>Dashboard</span></a>
        <a href="{{ route('user.projects.index') }}" @if (request()->routeIs('user.projects.*')) aria-current="page" @endif title="Assigned Projects" aria-label="Assigned Projects"><flux:icon.folder /><span>Assigned Projects</span></a>
        <a href="{{ route('user.inventory.index') }}" @if (request()->routeIs('user.inventory.*')) aria-current="page" @endif title="ICT Inventory" aria-label="ICT Inventory"><flux:icon.computer-desktop /><span>ICT Inventory</span></a>
        <a href="{{ route('assets.scanner') }}" @if(request()->routeIs('assets.scanner')) aria-current="page" @endif title="Scan QR Code" aria-label="Scan QR Code"><flux:icon.qr-code /><span>Scan QR Code</span></a>
    </nav>
@endsection
