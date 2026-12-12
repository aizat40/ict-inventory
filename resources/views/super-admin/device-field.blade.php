<div>
    <label for="device-{{ $field }}">{{ $label }} @if ($required ?? false) * @endif</label>
    @php
        $value = old($field, $selected?->{$field});
    @endphp
    <input id="device-{{ $field }}" name="{{ $field }}" type="{{ $inputType ?? 'text' }}" maxlength="{{ $max }}" value="{{ is_string($value) ? $value : '' }}" @if ($required ?? false) required @endif @error($field) aria-invalid="true" aria-describedby="device-error-{{ $field }}" @enderror>
    @error($field) <p class="field-error" id="device-error-{{ $field }}">{{ $message }}</p> @enderror
</div>
