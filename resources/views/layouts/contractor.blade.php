@extends('layouts.admin-workspace')
@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/contractor-workspace.css') }}">
@endpush
@section('workspace-role', 'Contractor Admin')

@section('workspace-identity')
    <div class="contractor-sidebar-identity">
        <small>Contractor workspace</small>
        <strong>{{ $contractor->company_name }}</strong>
    </div>
@endsection

@section('workspace-navigation')
    <nav aria-label="Main">
        <a href="{{ route('contractor.dashboard') }}" @if (request()->routeIs('contractor.dashboard')) aria-current="page" @endif title="Dashboard" aria-label="Dashboard"><flux:icon.squares-2x2 /><span>Dashboard</span></a>
        <a href="{{ route('contractor.projects.index') }}" @if (request()->routeIs('contractor.projects.*')) aria-current="page" @endif title="My Projects" aria-label="My Projects"><flux:icon.folder /><span>My Projects</span></a>
        <a href="{{ route('contractor.inventory.index') }}" @if (request()->routeIs('contractor.inventory.*')) aria-current="page" @endif title="ICT Inventory" aria-label="ICT Inventory"><flux:icon.computer-desktop /><span>ICT Inventory</span></a>
        <a href="{{ route('assets.scanner') }}" @if(request()->routeIs('assets.scanner')) aria-current="page" @endif title="Scan QR Code" aria-label="Scan QR Code"><flux:icon.qr-code /><span>Scan QR Code</span></a>
    </nav>
@endsection

@section('workspace-top')
    <span class="contractor-top-name">{{ $contractor->company_name }}</span>
@endsection
