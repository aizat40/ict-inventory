<?php

namespace App\Http\Requests;

class StoreContractorDeviceRequest extends SaveDeviceRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view-contractor-dashboard') === true;
    }

    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['contractor_id']);

        return $rules;
    }

    protected function getRedirectUrl(): string
    {
        return route('contractor.inventory.index', ['mode' => 'add']);
    }
}

