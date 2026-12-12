@php
    $returnUrl = $directory.'#'.($selected ? $mode.'-'.$selected->id : 'add');
    $formRole = old('role', $selected?->role);
@endphp
<dialog class="contractor-dialog user-dialog" open aria-labelledby="dialog-title" data-return="{{ $returnUrl }}">
    <div class="dialog-heading">
        <h2 id="dialog-title">{{ match ($mode) { 'add' => 'Add User', 'edit' => 'Edit User', 'password' => 'Reset Password', 'disable' => 'Disable Account', 'enable' => 'Enable Account', default => 'User Details' } }}</h2>
        <a class="icon-action" href="{{ $returnUrl }}" aria-label="Close dialog"><flux:icon.x-mark /></a>
    </div>
    @if ($errors->any())
        <div class="feedback failure" role="alert" tabindex="-1" data-error-summary>
            @foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach
        </div>
    @endif
    @if (session('operationError')) <p class="feedback failure" role="alert">{{ session('operationError') }}</p> @endif

    @if ($mode === 'view')
        <dl class="contractor-details">
            @foreach ([
                'User ID' => $selected->id, 'Full Name' => $selected->name, 'Email Address' => $selected->email,
                'Role' => $roles[$selected->role] ?? ($selected->role === null ? 'Unassigned' : 'Invalid role'),
                'Contractor' => $selected->contractor?->company_name,
                'Account Status' => $selected->disabled_at ? 'Disabled' : 'Active',
                'Created' => $selected->created_at?->format('j M Y, H:i'), 'Updated' => $selected->updated_at?->format('j M Y, H:i'),
                'Disabled At' => $selected->disabled_at?->format('j M Y, H:i'),
            ] as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value ?? '—' }}</dd></div>
            @endforeach
        </dl>
        @if ($selected->role === 'user')
            <p>{{ $selected->assigned_projects_count }} assigned {{ Str::plural('project', $selected->assigned_projects_count) }}</p>
            <a class="secondary-action" href="{{ route('super-admin.project-access.index', ['user' => $selected->id]) }}">Manage Project Access</a>
        @endif
    @elseif (in_array($mode, ['enable', 'disable'], true))
        <form method="post" action="{{ route('super-admin.users.'.$mode, $selected) }}">
            @csrf
            @method('PATCH')
            <p>{{ ucfirst($mode) }} the account for <strong>{{ $selected->name }}</strong>?</p>
            <div class="dialog-actions">
                <a class="secondary-action" autofocus href="{{ $returnUrl }}">Cancel</a>
                <button class="{{ $mode === 'disable' ? 'danger-action' : 'primary-action' }}" type="submit">{{ ucfirst($mode) }} Account</button>
            </div>
        </form>
    @else
        <form method="post" action="{{ $mode === 'add' ? route('super-admin.users.store') : route($mode === 'password' ? 'super-admin.users.password' : 'super-admin.users.update', $selected) }}">
            @csrf
            @if ($mode !== 'add') @method('PATCH') @endif
            @if ($mode === 'password') <p>Set a new password for <strong>{{ $selected->name }}</strong>. Their current sessions will be revoked.</p> @endif
            <div class="contractor-fields">
                @if ($mode !== 'password')
                    @foreach (['name' => ['Full Name', 'text'], 'email' => ['Email Address', 'email']] as $field => [$label, $type])
                        <div>
                            <label for="user-{{ $field }}">{{ $label }} *</label>
                            <input id="user-{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ is_string(old($field, $selected?->{$field})) ? old($field, $selected?->{$field}) : '' }}" maxlength="255" required @if($field === 'name') autofocus @endif @error($field) aria-invalid="true" aria-describedby="user-error-{{ $field }}" @enderror>
                            @error($field) <p class="field-error" id="user-error-{{ $field }}">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                    <div>
                        <label for="user-role">User Role *</label>
                        <select id="user-role" name="role" required>
                            <option value="">Select a role</option>
                            @foreach ($roles as $value => $label) <option value="{{ $value }}" @selected($formRole === $value)>{{ $label }}</option> @endforeach
                        </select>
                        @error('role') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="user-status">Account Status *</label>
                        <select id="user-status" name="status" required>
                            @foreach (['active' => 'Active', 'disabled' => 'Disabled'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $selected?->disabled_at ? 'disabled' : 'active') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="wide-field" data-contractor-field>
                        <label for="user-contractor">Assign Contractor</label>
                        <select id="user-contractor" name="contractor_id">
                            <option value="">Select an active contractor</option>
                            @foreach ($contractors->where('status', 'active')->whereNull('deleted_at') as $contractor)
                                <option value="{{ $contractor->id }}" @selected(old('contractor_id', $selected?->contractor_id) == $contractor->id)>{{ $contractor->company_name }}</option>
                            @endforeach
                        </select>
                        @if ($contractors->where('status', 'active')->whereNull('deleted_at')->isEmpty()) <small>No active contractors are available.</small> @endif
                        @error('contractor_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="wide-field role-notice" data-admin-notice>
                        <p>Super Admins receive full system access.</p>
                        @if ($selected?->role !== 'super_admin')
                            <label class="confirm-grant"><input type="checkbox" name="confirm_super_admin" value="1" @checked(old('confirm_super_admin'))> I confirm this Super Admin access grant.</label>
                            @error('confirm_super_admin') <p class="field-error">{{ $message }}</p> @enderror
                        @endif
                    </div>
                    <div class="wide-field role-notice" data-user-notice>Project access is assigned separately.</div>
                    @if ($selected?->role === 'user' && $selected->assigned_projects_count)
                        <p class="wide-field role-notice">Changing this account to another role removes its {{ $selected->assigned_projects_count }} regular-user project assignments.</p>
                    @endif
                @endif
                @if ($mode !== 'edit')
                    @if ($mode === 'password')
                        @include('super-admin.password-field', ['field' => 'current_password', 'label' => 'Your Current Password'])
                    @endif
                    @include('super-admin.password-field', ['field' => 'password', 'label' => $mode === 'password' ? 'New Password' : 'Password'])
                    @include('super-admin.password-field', ['field' => 'password_confirmation', 'label' => 'Confirm Password'])
                    <small class="wide-field">Use at least 12 characters, with uppercase and lowercase letters, a number and a symbol.</small>
                @endif
            </div>
            <div class="dialog-actions">
                <a class="secondary-action" href="{{ $returnUrl }}">Cancel</a>
                <button class="primary-action" type="submit">{{ match ($mode) { 'add' => 'Create User', 'password' => 'Reset Password', default => 'Save Changes' } }}</button>
            </div>
        </form>
    @endif
</dialog>
