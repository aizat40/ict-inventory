<?php

namespace App\Http\Requests;

class StoreContractorProjectRequest extends SaveProjectRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view-contractor-dashboard') === true;
    }

    public function rules(): array
    {
        return $this->projectRules();
    }

    protected function contractNumberOwner(): string
    {
        return (string) $this->user()->contractor_id;
    }

    protected function getRedirectUrl(): string
    {
        return route('contractor.projects.index', ['mode' => 'add']);
    }
}

