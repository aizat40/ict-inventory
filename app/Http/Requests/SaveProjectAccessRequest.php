<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveProjectAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view-super-admin-dashboard') === true;
    }

    public function rules(): array
    {
        return [
            'revision' => ['required', 'string', 'size:64', 'alpha_num:ascii'],
            'grant' => ['sometimes', 'array', 'list'],
            'grant.*' => ['required', 'integer', 'min:1', 'distinct'],
            'revoke' => ['sometimes', 'array', 'list'],
            'revoke.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
