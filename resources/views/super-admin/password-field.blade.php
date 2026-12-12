<div>
    <label for="user-{{ $field }}">{{ $label }} *</label>
    <div class="password-control">
        <input id="user-{{ $field }}" type="password" name="{{ $field }}" required autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}" @error($field) aria-invalid="true" aria-describedby="user-error-{{ $field }}" @enderror>
        <button type="button" class="icon-action" data-toggle-password aria-label="Show {{ strtolower($label) }}" aria-controls="user-{{ $field }}" aria-pressed="false"><flux:icon.eye /></button>
    </div>
    @error($field) <p class="field-error" id="user-error-{{ $field }}">{{ $message }}</p> @enderror
</div>
