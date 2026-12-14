@props(['selected' => null, 'agencyOptions'])

@php
    $fieldValue = function (string $field) use ($selected): string {
        $value = old($field, $selected?->{$field});
        return is_string($value) ? $value : '';
    };
@endphp

<div class="wide-field">
    <label for="field-project_title">Project Title <span aria-hidden="true">*</span></label>
    <textarea id="field-project_title" name="project_title" rows="3" maxlength="5000" required @if ($errors->has('project_title')) aria-invalid="true" aria-describedby="error-project_title" @endif>{{ $fieldValue('project_title') }}</textarea>
    @error('project_title')<p class="field-error" id="error-project_title">{{ $message }}</p>@enderror
</div>
<div>
    <label for="field-contract_number">Contract Number <span aria-hidden="true">*</span></label>
    <input id="field-contract_number" name="contract_number" type="text" maxlength="150" required value="{{ $fieldValue('contract_number') }}" @if ($errors->has('contract_number')) aria-invalid="true" aria-describedby="error-contract_number" @endif>
    @error('contract_number')<p class="field-error" id="error-contract_number">{{ $message }}</p>@enderror
</div>
<div>
    <label for="field-agency">Agency / Organization <span aria-hidden="true">*</span></label>
    <input id="field-agency" name="agency" type="text" maxlength="255" required list="agency-options" value="{{ $fieldValue('agency') }}" @if ($errors->has('agency')) aria-invalid="true" aria-describedby="error-agency" @endif>
    <datalist id="agency-options">
        @foreach ($agencyOptions as $option)
            <option value="{{ $option }}"></option>
        @endforeach
    </datalist>
    @error('agency')<p class="field-error" id="error-agency">{{ $message }}</p>@enderror
</div>
