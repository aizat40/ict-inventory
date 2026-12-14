<?php

namespace App\Http\Requests;

use App\Models\Contractor;
use App\Models\Project;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view-super-admin-dashboard') === true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];
        foreach (['project_title', 'contract_number', 'agency', 'contractor_id'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $normalized[$field] = trim($value);
            }
            if (is_int($value)) {
                $normalized[$field] = (string) $value;
            }
        }
        if (isset($normalized['agency'])) {
            $normalized['agency'] = Contractor::normalize($normalized['agency']);
        }
        if (array_key_exists('project_title', $normalized)) {
            $normalized['project_title'] = Project::normalizeTitle($normalized['project_title']);
        }
        $this->merge($normalized);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $target = $this->route('project');
        $target = $target instanceof Project ? $target : null;

        return [
            'contractor_id' => ['bail', 'required', 'integer', $this->contractorRule($target)],
            ...$this->projectRules($target),
            'confirm_ownership_change' => [
                Rule::when(fn (): bool => $this->ownershipChange($target), ['accepted']),
                Rule::when(fn (): bool => $this->ownershipChange($target), ['required']),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'contractor_id.required' => 'Select a contractor company for this project.',
            'confirm_ownership_change.required' => 'Confirm the contractor ownership change.',
            'confirm_ownership_change.accepted' => 'Confirm the contractor ownership change.',
        ];
    }

    private function ownershipChange(?Project $target): bool
    {
        if ($target === null || ! $this->has('contractor_id')) {
            return false;
        }

        return (string) $this->input('contractor_id') !== (string) $target->contractor_id;
    }

    private function contractorRule(?Project $target): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($target): void {
            $contractor = Contractor::withTrashed()->whereKey($value)->first();
            if ($contractor === null) {
                $fail('Select a valid contractor company for this project.');

                return;
            }

            $reassigning = $target === null || (int) $value !== (int) $target->contractor_id;
            if ($reassigning && ($contractor->trashed() || $contractor->status !== 'active')) {
                $fail('Only active contractor companies can receive new projects.');
            }

            if ($reassigning && $target !== null) {
                $devices = Project::deviceCount($target->getKey());
                $access = Project::accessCount($target->getKey());
                if (($devices ?? 0) > 0 || ($access ?? 0) > 0) {
                    $fail('This project has dependent device or access records. Transferring ownership is blocked until an approved transfer policy exists.');
                }
            }
        };
    }

    protected function projectRules(?Project $target = null): array
    {
        return [
            'project_title' => ['bail', 'required', 'string', 'max:5000'],
            'contract_number' => ['bail', 'required', 'string', 'max:150', $this->uniqueContractNumber($target)],
            'agency' => ['bail', 'required', 'string', 'max:255'],
        ];
    }

    protected function contractNumberOwner(): mixed
    {
        return $this->input('contractor_id');
    }

    private function uniqueContractNumber(?Project $target): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($target): void {
            $contractorId = $this->contractNumberOwner();
            if (! is_string($contractorId) || ! ctype_digit($contractorId)) {
                return;
            }

            if (Project::contractNumberExists((int) $contractorId, (string) $value, $target)) {
                $fail('This contract number is already registered for the selected contractor.');
            }
        };
    }
}
