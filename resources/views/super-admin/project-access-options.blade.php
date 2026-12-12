@php
    $endpoint = route('super-admin.project-access.projects', $target);
    $projects->withPath($endpoint);
@endphp
<div data-permission-fragment>
    <div class="directory-tools project-options-toolbar">
        <h2>Project permissions</h2>
        <form action="{{ $endpoint }}" method="get" class="permission-filters" data-project-filter>
            <div class="filter-wide"><label for="project-q">Search projects</label><input type="search" id="project-q" name="q" placeholder="Title, contract, contractor or agency" value="{{ $filters['q'] ?? '' }}"></div>
            <div><label for="project-contractor">Contractor</label><select id="project-contractor" name="contractor">
                <option value="">All Contractors</option>
                @foreach ($contractors as $contractor)
                    <option value="{{ $contractor->id }}" @selected(($filters['contractor'] ?? '') === (string) $contractor->id)>{{ $contractor->company_name }}</option>
                @endforeach
            </select></div>
            <div><label for="project-agency">Agency</label><select id="project-agency" name="agency">
                <option value="">All Agencies</option>
                @foreach ($agencies as $agency)
                    <option value="{{ $agency }}" @selected(($filters['agency'] ?? '') === $agency)>{{ $agency }}</option>
                @endforeach
            </select></div>
            <div><label for="project-state">Assignment</label><select id="project-state" name="state">
                @foreach (['' => 'All Projects', 'assigned' => 'Assigned Projects', 'unassigned' => 'Unassigned Projects', 'restricted' => 'Restricted Assignments'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['state'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select></div>
            <button class="secondary-action" type="submit">Filter Projects</button>
            @if ($filters) <a class="quiet-action" data-options-link href="{{ $endpoint }}">Clear Filters</a> @endif
        </form>
        <div class="permission-tools">
            <button class="secondary-action" type="button" data-select-visible>Select All Visible</button>
            <button class="secondary-action" type="button" data-clear-visible>Clear Visible</button>
            <a class="quiet-action" data-options-link href="{{ route('super-admin.project-access.projects', ['user' => $target->id, 'state' => 'assigned']) }}">View Assigned Projects</a>
            <button class="quiet-action revoke-button" type="button" data-revoke-all>Revoke All Access</button>
        </div>
    </div>
    @forelse ($projects->getCollection()->groupBy('contractor_id') as $group)
        <h3 class="permission-group">{{ $group->first()->contractor->company_name }}</h3>
        @foreach ($group as $project)
            @php
                $restricted = $target->disabled_at || $project->contractor->trashed() || $project->contractor->status !== 'active';
            @endphp
            <label class="permission-project">
                <input type="checkbox" data-project="{{ $project->id }}" @if($restricted) data-restricted @endif @checked($project->assigned) @disabled($restricted && !$project->assigned)>
                <span class="project-label">
                    <strong>{{ $project->project_title }}</strong>
                    <small>{{ $project->contract_number }} · {{ $project->agency }}</small>
                    <small>{{ $project->devices_count }} {{ Str::plural('device', $project->devices_count) }}</small>
                </span>
                <small class="permission-state" data-project-state>{{ $restricted ? 'Restricted' : ($project->assigned ? 'Assigned' : 'Available') }}</small>
            </label>
        @endforeach
    @empty
        <div class="empty directory-empty"><p>No projects match these filters.</p><small>Try a different search or clear the filters.</small></div>
    @endforelse
    <nav class="permission-pagination" aria-label="Project pages">
        <small>{{ $projects->total() }} {{ Str::plural('project', $projects->total()) }} · Page {{ $projects->currentPage() }} / {{ $projects->lastPage() }}</small>
        @if ($projects->previousPageUrl()) <a data-options-link href="{{ $projects->previousPageUrl() }}">Previous</a> @endif
        @if ($projects->nextPageUrl()) <a data-options-link href="{{ $projects->nextPageUrl() }}">Next</a> @endif
    </nav>
</div>
