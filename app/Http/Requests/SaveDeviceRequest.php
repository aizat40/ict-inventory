<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view-super-admin-dashboard') === true;
    }

    public function rules(): array
    {
        return [
            'contractor_id' => $this->isMethod('post') ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'project_id' => $this->isMethod('post') ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'device_type_id' => ['required', 'integer', 'min:1'],
            'device_model_id' => ['required', 'integer', 'min:1'],
            'department' => ['required', 'string', 'max:255'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'contact_number' => ['required', 'string', 'max:30', 'regex:/^\+?(?=[0-9 ()-]*[0-9])[0-9 ()-]+$/D'],
            'processor' => ['nullable', 'string', 'max:150'],
            'ram' => ['nullable', 'string', 'max:100'],
            'hard_disk' => ['nullable', 'string', 'max:150'],
            'serial_number' => ['required', 'string', 'max:150'],
            'running_number' => ['required', 'string', 'max:100'],
            'confirm_duplicate_serial' => ['sometimes', 'accepted'],
        ];
    }
}
