@extends('layouts.super-admin')
@section('title', 'Project Access')
@section('breadcrumb', 'Management')
@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/contractors.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard/project-access.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('dashboard/project-access.js') }}" defer></script>
@endpush

@section('content')
<div class="contractor-page permission-page">
    <div class="intro">
        <h1>Project Access Management</h1>
        <p>Control which projects and ICT hardware records each user can access.</p>
        <p>Regular users can view assigned projects and register assets within them. They cannot change projects or edit or delete assets.</p>
    </div>
    <section class="metrics" aria-label="Project access totals">
        @foreach ($totals as $label => $total)
            <article class="metric">
                <div class="metric-head"><h2>{{ $label }}</h2><flux:icon.key /></div>
                <strong class="count">{{ number_format($total) }}</strong>
                <small>{{ match($label) { 'Total Project Assignments' => 'Stored, including restricted', 'Total Regular Users' => 'Active and disabled', default => 'Effective access' } }}</small>
            </article>
        @endforeach
    </section>
    <div class="permission-layout">
        <section class="directory-panel user-pane" aria-labelledby="user-pane-title">
            <div class="directory-tools">
                <h2 id="user-pane-title">Regular users</h2>
                <form method="get" action="{{ route('super-admin.project-access.index') }}" class="permission-filters">
                    @if ($selected) <input type="hidden" name="user" value="{{ $selected->id }}"> @endif
                    <div class="filter-wide"><label for="user-q">Search users</label><input type="search" name="user_q" id="user-q" placeholder="Name or email" value="{{ $userFilters['user_q'] ?? '' }}"></div>
                    <div><label for="account-filter">Account status</label><select name="account" id="account-filter">
                        @foreach (['' => 'All', 'active' => 'Active', 'disabled' => 'Disabled'] as $value => $label)
                            <option value="{{ $value }}" @selected(($userFilters['account'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select></div>
                    <div><label for="access-filter">Access status</label><select name="access" id="access-filter">
                        @foreach (['' => 'All', 'with' => 'With access', 'without' => 'Without access'] as $value => $label)
                            <option value="{{ $value }}" @selected(($userFilters['access'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select></div>
                    <button type="submit" class="secondary-action">Filter users</button>
                </form>
            </div>
            @forelse ($users as $account)
                <a class="permission-user" data-user-link href="{{ route('super-admin.project-access.index', ['user' => $account->id] + $userFilters + ($users->currentPage() > 1 ? ['users_page' => $users->currentPage()] : [])) }}" @if ($selected?->is($account)) aria-current="page" @endif>
                    <span class="avatar" aria-hidden="true">{{ $account->initials() }}</span>
                    <span class="user-label">
                        <strong>{{ $account->name }}</strong><small>{{ $account->email }}</small>
                        <small>{{ $account->disabled_at ? 'Disabled' : 'Active' }} · {{ $account->assigned_projects_count }} assigned · {{ $account->disabled_at ? 0 : $account->eligible_count }} effective</small>
                    </span>
                </a>
            @empty
                <p class="empty">No users match these filters.</p>
            @endforelse
            <nav class="permission-pagination" aria-label="User pages">
                @if ($users->previousPageUrl()) <a href="{{ $users->previousPageUrl() }}">Previous</a> @endif
                <small>{{ $users->currentPage() }} / {{ $users->lastPage() }}</small>
                @if ($users->nextPageUrl()) <a href="{{ $users->nextPageUrl() }}">Next</a> @endif
            </nav>
        </section>
        <section class="directory-panel permission-panel" aria-labelledby="permission-title">
            @if ($selected)
                <div class="directory-tools">
                    <h2 id="permission-title">{{ $selected->name }}</h2>
                    <p class="account-meta">{{ $selected->email }} · {{ $selected->disabled_at ? 'Disabled' : 'Active' }}</p>
                    <dl class="permission-stats">
                        <div><dt>Stored assignments</dt><dd>{{ $stats['assigned'] }}</dd></div>
                        <div><dt>Accessible projects</dt><dd>{{ $stats['effective'] }}</dd></div>
                        <div><dt>Accessible devices</dt><dd>{{ $stats['devices'] }}</dd></div>
                    </dl>
                    @if ($selected->disabled_at) <p class="feedback">Enable this account in User Management to grant new access.</p> @endif
                </div>
                <div id="permission-editor" data-url="{{ route('super-admin.project-access.update', $selected) }}" data-workspace="{{ route('super-admin.project-access.index', ['user' => $selected->id] + $userFilters) }}" data-csrf="{{ csrf_token() }}" data-revision="{{ $revision }}" data-assigned="{{ json_encode($assignedIds) }}">
                    <noscript><p class="feedback">Enable JavaScript to filter projects and save permission changes.</p></noscript>
                    <div id="permission-options">{!! $projectPanel !!}</div>
                    <footer class="permission-save">
                        <div>
                            <p id="permission-pending" aria-live="polite"></p>
                            <p id="permission-feedback" role="status"></p>
                        </div>
                        <div class="permission-tools">
                            <button type="button" class="secondary-action" id="reset-permissions" disabled>Reset Pending Changes</button>
                            <button type="button" class="primary-action" id="save-permissions" disabled>Save Permissions</button>
                        </div>
                    </footer>
                </div>
                <dialog class="contractor-dialog" id="permission-confirm" aria-labelledby="confirmation-title">
                    <div class="dialog-heading"><h2 id="confirmation-title"></h2></div>
                    <p id="confirmation-message"></p>
                    <div class="dialog-actions">
                        <button class="secondary-action" type="button" data-confirm-cancel autofocus>Cancel</button>
                        <button class="secondary-action" type="button" data-confirm-discard hidden>Discard Changes</button>
                        <button class="primary-action" type="button" data-confirm-action></button>
                    </div>
                </dialog>
            @else
                <div class="permission-instruction">
                    <flux:icon.key />
                    <h2 id="permission-title">Choose a user</h2>
                    <p>Select a regular user to review and manage their project access.</p>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
