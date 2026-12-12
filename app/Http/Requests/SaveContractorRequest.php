<?php

namespace App\Http\Requests;

use App\Models\Contractor;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveContractorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view-super-admin-dashboard') === true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];
        foreach (['company_name', 'registration_number', 'contact_person', 'contact_number', 'email'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $normalized[$field] = Contractor::normalize($value);
            }
        }
        if ($this->isMethod('post') && ! $this->has('status')) {
            $normalized['status'] = 'active';
        }
        $this->merge($normalized);
    }

    public function rules(): array
    {
        return [
            'company_name' => ['bail', 'required', 'string', 'max:255', $this->uniqueIdentity('company_name')],
            'registration_number' => ['bail', 'nullable', 'string', 'max:100', $this->uniqueIdentity('registration_number')],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:30', 'regex:/^\+?(?=[0-9 ()-]*[0-9])[0-9 ()-]+$/D'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::in(Contractor::STATUSES)],
        ];
    }

    private function uniqueIdentity(string $field): Closure
    {
        return function (string $attribute, string $value, Closure $fail) use ($field): void {
            $query = Contractor::withTrashed()->where($field.'_key', Contractor::identityKey($value));
            if ($contractor = $this->route('contractor')) {
                $query->whereKeyNot($contractor->getKey());
            }
            if ($query->exists()) {
                $fail('This '.str_replace('_', ' ', $field).' is already reserved by a contractor record.');
            }
        };
    }
}
