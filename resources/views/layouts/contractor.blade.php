@extends('layouts.admin-workspace')
@section('workspace-role', 'Contractor Admin')

@section('workspace-identity')
    <div class="contractor-sidebar-identity">
        <small>Contractor workspace</small>
        <strong>{{ $contractor->company_name }}</strong>
    </div>
@endsection

@section('workspace-navigation')
    <nav aria-label="Main">
        <a href="{{ route('contractor.dashboard') }}" aria-current="page" title="Dashboard" aria-label="Dashboard"><flux:icon.squares-2x2 /><span>Dashboard</span></a>
    </nav>
@endsection

@section('workspace-top')
    <span class="contractor-top-name">{{ $contractor->company_name }}</span>
@endsection
