@php
    $returnUrl = route('user.inventory.index', $filters);
    $selectedType = old('device_type_id');
@endphp
<dialog class="contractor-dialog inventory-dialog user-device-registration" open aria-labelledby="user-device-dialog-title" data-return="{{ $returnUrl }}">
    <div class="dialog-heading">
        <h2 id="user-device-dialog-title">Register Asset</h2>
        <a class="icon-action" href="{{ $returnUrl }}" aria-label="Close dialog"><flux:icon.x-mark /></a>
    </div>
    @if ($errors->any())
        <div class="feedback failure" role="alert" tabindex="-1" data-inventory-errors>Review the highlighted fields and try again.
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    @if (session('operationError'))<p class="feedback failure" role="alert">{{ session('operationError') }}</p>@endif

    <form method="post" action="{{ route('user.inventory.store') }}">
        @csrf
        <fieldset>
            <legend>Project Information</legend>
            <div class="contractor-fields">
                <div>
                    <label for="register-contractor">Contractor Company <span aria-hidden="true">*</span></label>
                    <select id="register-contractor" name="contractor_id" required @if ($errors->has('contractor_id')) aria-invalid="true" aria-describedby="device-error-contractor_id" @endif>
                        <option value="">Select contractor</option>
                        @foreach ($companies as $id => $name)
                            <option value="{{ $id }}" @selected((string) $selectedContractor === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('contractor_id')<p class="field-error" id="device-error-contractor_id">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="register-project">Assigned Project <span aria-hidden="true">*</span></label>
                    <select id="register-project" name="project_id" required @if ($errors->has('project_id')) aria-invalid="true" aria-describedby="device-error-project_id" @endif>
                        <option value="">Select assigned project</option>
                        @foreach ($projects as $project)
                            <option data-parent="{{ $project->contractor_id }}" value="{{ $project->id }}" @selected((string) $selectedProject === (string) $project->id)>{{ $project->project_title }} ({{ $project->contract_number }})</option>
                        @endforeach
                    </select>
                    <small data-project-hint aria-live="polite"></small>
                    @error('project_id')<p class="field-error" id="device-error-project_id">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset>
            <legend>Hardware Classification</legend>
            <div class="contractor-fields">
                <div><label for="register-device-type">Device Type <span aria-hidden="true">*</span></label>
                    <select id="register-device-type" name="device_type_id" required @if ($errors->has('device_type_id')) aria-invalid="true" aria-describedby="device-error-device_type_id" @endif>
                        <option value="">Select device type</option>
                        @foreach ($types as $id => $name)
                            <option data-specs="{{ $typeSpecs[$id] ? 'yes' : 'no' }}" value="{{ $id }}" @selected((string) $selectedType === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('device_type_id')<p class="field-error" id="device-error-device_type_id">{{ $message }}</p>@enderror
                </div>
                <div><label for="register-model">Model <span aria-hidden="true">*</span></label>
                    <select id="register-model" name="device_model_id" required @if ($errors->has('device_model_id')) aria-invalid="true" aria-describedby="device-error-device_model_id" @endif>
                        <option value="">Select model</option>
                        @foreach ($catalogModels as $model)
                            <option data-parent="{{ $model->device_type_id }}" data-brand="{{ $model->brand }}" value="{{ $model->id }}" @selected(old('device_model_id') == $model->id)>{{ $model->model_name }} · {{ $model->brand }}</option>
                        @endforeach
                    </select>
                    <small data-model-hint data-no-models="No models are available for this device type. Please contact Super Admin." aria-live="polite"></small>
                    @error('device_model_id')<p class="field-error" id="device-error-device_model_id">{{ $message }}</p>@enderror
                </div>
                <div><label for="derived-brand">Brand</label><input id="derived-brand" readonly placeholder="Derived from model" value="{{ old('device_model_id') ? $catalogModels->firstWhere('id', old('device_model_id'))?->brand : '' }}"></div>
            </div>
        </fieldset>

        <fieldset id="hardware-specs">
            <legend>Technical Specifications</legend>
            <div class="contractor-fields">
                @include('super-admin.device-field', ['field' => 'processor', 'label' => 'Processor', 'max' => 150, 'required' => false])
                @include('super-admin.device-field', ['field' => 'ram', 'label' => 'RAM', 'max' => 100, 'required' => false])
                @include('super-admin.device-field', ['field' => 'hard_disk', 'label' => 'Hard Disk / Storage', 'max' => 150, 'required' => false])
            </div>
        </fieldset>

        <fieldset>
            <legend>Asset Identification</legend>
            <div class="contractor-fields">
                @include('super-admin.device-field', ['field' => 'serial_number', 'label' => 'Serial Number', 'max' => 150, 'required' => true])
                @include('super-admin.device-field', ['field' => 'running_number', 'label' => 'Running Number', 'max' => 100, 'required' => true])
            </div>
        </fieldset>

        <fieldset>
            <legend>Recipient Information</legend>
            <div class="contractor-fields">
                @include('super-admin.device-field', ['field' => 'department', 'label' => 'Department / Jabatan', 'max' => 255, 'required' => true])
                @include('super-admin.device-field', ['field' => 'recipient_name', 'label' => 'Recipient Name', 'max' => 255, 'required' => true])
                @include('super-admin.device-field', ['field' => 'contact_number', 'label' => 'Contact Number', 'max' => 30, 'required' => true, 'inputType' => 'tel'])
            </div>
        </fieldset>
        <div class="dialog-actions">
            <a class="secondary-action" href="{{ $returnUrl }}">Cancel</a>
            <button class="primary-action" type="submit">Register Asset</button>
        </div>
    </form>
</dialog>
