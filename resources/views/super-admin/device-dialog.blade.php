@php
    $trigger = $selected ? $mode.'-'.$selected->id : ($mode === 'model' ? 'add-model' : 'add');
    $returnUrl = $directory.'#'.$trigger;
    $typeId = old('device_type_id', $selected?->model->device_type_id ?? $selectedType);
@endphp
<dialog class="contractor-dialog inventory-dialog" open aria-labelledby="dialog-title" data-return="{{ $returnUrl }}">
    <div class="dialog-heading">
        <h2 id="dialog-title">{{ match ($mode) { 'add' => 'Register Device', 'model' => 'Add Model', 'edit' => 'Edit Device', 'delete' => 'Archive Device', default => 'Device Details' } }}</h2>
        <a class="icon-action" href="{{ $returnUrl }}" aria-label="Close dialog"><flux:icon.x-mark /></a>
    </div>
    @if ($errors->any())
        <div class="feedback failure" role="alert" tabindex="-1" data-inventory-errors>
            @foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach
        </div>
    @endif
    @if (session('operationError')) <p class="feedback failure" role="alert">{{ session('operationError') }}</p> @endif
    @if ($mode === 'view')
        @include('super-admin.device-details')
    @elseif ($mode === 'delete')
        <form method="post" action="{{ route('super-admin.devices.destroy', $selected) }}">
            @csrf
            @method('DELETE')
            <p>Archive device <strong>{{ $selected->running_number }}</strong>? Its running number stays reserved for this project.</p>
            <div class="dialog-actions"><a class="secondary-action" href="{{ $returnUrl }}" autofocus>Cancel</a><button class="danger-action" type="submit">Archive Device</button></div>
        </form>
    @elseif ($mode === 'model')
        <form method="post" action="{{ route('super-admin.devices.models.store') }}">
            @csrf
            <div class="contractor-fields">
                <div class="wide-field"><label for="catalog-type">Device Type *</label>
                    <select id="catalog-type" name="device_type_id" required autofocus>
                        <option value="">Select device type</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->id }}" @selected($typeId == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                @include('super-admin.device-field', ['field' => 'brand', 'label' => 'Brand', 'max' => 100, 'required' => true])
                @include('super-admin.device-field', ['field' => 'model_name', 'label' => 'Model Name', 'max' => 150, 'required' => true])
            </div>
            <div class="dialog-actions"><a class="secondary-action" href="{{ $returnUrl }}">Cancel</a><button class="primary-action" type="submit">Add Model</button></div>
        </form>
    @else
        <form method="post" action="{{ $selected ? route('super-admin.devices.update', $selected) : route('super-admin.devices.store') }}">
            @csrf
            @if ($selected) @method('PATCH') @endif
            <fieldset>
                <legend>Project Information</legend>
                @if ($selected)
                    <p>{{ $selected->project->contractor->company_name }} · {{ $selected->project->project_title }}</p>
                @else
                    <div class="contractor-fields">
                        <div><label for="register-contractor">Contractor Company *</label><select id="register-contractor" name="contractor_id" required autofocus>
                            <option value="">Select contractor</option>
                            @foreach ($contractors->where('status', 'active')->whereNull('deleted_at') as $contractor)
                                <option value="{{ $contractor->id }}" @selected(old('contractor_id') == $contractor->id)>{{ $contractor->company_name }}</option>
                            @endforeach
                        </select></div>
                        <div><label for="register-project">Project *</label><select id="register-project" name="project_id" required>
                            <option value="">Select project</option>
                            @foreach ($projects->whereNull('deleted_at') as $project)
                                <option data-parent="{{ $project->contractor_id }}" value="{{ $project->id }}" @selected(old('project_id') == $project->id)>{{ $project->project_title }} ({{ $project->contract_number }})</option>
                            @endforeach
                        </select><small data-project-hint aria-live="polite"></small></div>
                    </div>
                @endif
            </fieldset>
            <fieldset>
                <legend>Hardware Classification</legend>
                <div class="contractor-fields">
                    <div><label for="register-device-type">Device Type *</label><select id="register-device-type" name="device_type_id" required>
                        <option value="">Select device type</option>
                        @foreach ($types as $type)
                            <option data-specs="{{ $type->requires_computer_specs ? 'yes' : 'no' }}" value="{{ $type->id }}" @selected($typeId == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select></div>
                    <div><label for="register-model">Model *</label><select id="register-model" name="device_model_id" required>
                        <option value="">Select model</option>
                        @foreach ($models as $model)
                            <option data-parent="{{ $model->device_type_id }}" data-brand="{{ $model->brand }}" value="{{ $model->id }}" @selected(old('device_model_id', $selected?->device_model_id) == $model->id)>{{ $model->model_name }} · {{ $model->brand }}</option>
                        @endforeach
                    </select><small data-model-hint aria-live="polite"></small></div>
                    <div><label for="derived-brand">Brand</label><input id="derived-brand" readonly placeholder="Derived from model" value="{{ $selected?->model->brand }}"></div>
                    @if (!$selected)
                        <div class="model-action"><a class="quiet-action" data-add-model href="{{ route('super-admin.devices.index', $filters + ['mode' => 'model']) }}">Add a model</a></div>
                    @endif
                </div>
            </fieldset>
            <fieldset id="hardware-specs">
                <legend>Technical Specification</legend>
                <div class="contractor-fields">
                    @include('super-admin.device-field', ['field' => 'processor', 'label' => 'Processor', 'max' => 150])
                    @include('super-admin.device-field', ['field' => 'ram', 'label' => 'RAM', 'max' => 100])
                    @include('super-admin.device-field', ['field' => 'hard_disk', 'label' => 'Hard Disk / Storage', 'max' => 150])
                </div>
            </fieldset>
            <fieldset>
                <legend>Device and Recipient Information</legend>
                <div class="contractor-fields">
                    @foreach (['serial_number' => ['Serial Number', 150], 'running_number' => ['Running Number', 100], 'department' => ['Department / Jabatan', 255], 'recipient_name' => ['Recipient Name', 255], 'contact_number' => ['Contact Number', 30]] as $field => [$label, $max])
                        @include('super-admin.device-field', ['field' => $field, 'label' => $label, 'max' => $max, 'required' => true, 'inputType' => $field === 'contact_number' ? 'tel' : 'text'])
                    @endforeach
                </div>
                @error('confirm_duplicate_serial')
                    <label class="serial-confirm"><input type="checkbox" name="confirm_duplicate_serial" value="1" required> Confirm registration with this duplicate serial number.</label>
                @enderror
            </fieldset>
            <div class="dialog-actions"><a class="secondary-action" href="{{ $returnUrl }}">Cancel</a><button class="primary-action" type="submit">{{ $selected ? 'Save Changes' : 'Register Device' }}</button></div>
        </form>
    @endif
</dialog>
