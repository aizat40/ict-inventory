<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveDeviceRequest;
use App\Http\Requests\StoreContractorDeviceRequest;
use App\Models\User;
use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\DeviceType;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeviceController
{
    public function contractorIndex(Request $request): View
    {
        return $this->directory($request, company: $this->contractorCompany($request));
    }

    public function contractorShow(Request $request, string $device): View
    {
        $company = $this->contractorCompany($request);
        $selected = $this->contractorDevices($request->user(), $company)
            ->with('model.type', 'project.contractor', 'creator:id,name')
            ->whereKey($device)->firstOrFail();

        return $this->directory($request, $selected, $company);
    }

    private function contractorCompany(Request $request): Contractor
    {
        $company = $request->user()->contractor;
        abort_unless($company && $company->status === 'active' && ! $company->trashed(), 403);

        return $company;
    }

    private function contractorProjects(User $account, int $companyId): Builder
    {
        return Project::visibleTo($account)->where('projects.contractor_id', $companyId);
    }

    private function contractorDevices(User $account, Contractor $company): Builder
    {
        return Device::query()->whereIn('devices.project_id', $this->contractorProjects($account, $company->id)->select('projects.id'));
    }

    public function contractorStore(StoreContractorDeviceRequest $request): RedirectResponse
    {
        return $this->save($request);
    }

    public function contractorDestroy(Request $request, string $device): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $device): void {
                $account = $this->lockContractorAccount($request->user());
                $candidate = Device::query()->whereIn('project_id', $this->contractorProjects($account, $account->contractor_id)->select('projects.id'))
                    ->whereKey($device)->firstOrFail();
                abort_unless($this->lockOwnedProject($account, $candidate->project_id), 404);
                $record = Device::query()->where('project_id', $candidate->project_id)->whereKey($device)->lockForUpdate()->firstOrFail();
                $record->delete();
            }, 3);
        } catch (QueryException) {
            Log::warning('Contractor device deletion failed.');

            return to_route('contractor.inventory.show', ['device' => $device, 'mode' => 'delete'])
                ->with('operationError', 'The device could not be deleted. Try again.');
        }

        return to_route('contractor.inventory.index')->with('notice', 'Device deleted.');
    }

    private function lockContractorAccount(User $current): User
    {
        $account = User::query()->lockForUpdate()->find($current->id);
        abort_unless($account && $account->role === 'contractor_admin' && $account->disabled_at === null
            && $account->contractor_id && $account->sessionFingerprint() === $current->sessionFingerprint(), 403);

        return $account;
    }

    private function lockOwnedProject(User $account, int $projectId): ?Project
    {
        $project = Project::where('contractor_id', $account->contractor_id)->lockForUpdate()->find($projectId);
        $company = Contractor::query()->lockForUpdate()->find($account->contractor_id);
        abort_unless($company?->status === 'active', 403);

        return $project;
    }

    public function index(Request $request): View
    {
        return $this->directory($request);
    }

    public function show(Request $request, Device $device): View
    {
        return $this->directory($request, $device->load('model.type', 'project.contractor', 'creator'));
    }

    public function store(SaveDeviceRequest $request): RedirectResponse
    {
        return $this->save($request);
    }

    public function update(SaveDeviceRequest $request, Device $device): RedirectResponse
    {
        return $this->save($request, $device);
    }

    public function destroy(Device $device): RedirectResponse
    {
        try {
            $device->delete();
        } catch (QueryException) {
            Log::warning('Device archive failed.');

            return back()->with('operationError', 'The device could not be archived. Try again.');
        }

        return to_route('super-admin.devices.index')->with('notice', 'Device archived.');
    }

    public function storeModel(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'device_type_id' => ['required', 'integer', 'exists:device_types,id'],
            'brand' => ['required', 'string', 'max:100'],
            'model_name' => ['required', 'string', 'max:150'],
        ]);

        try {
            DeviceModel::create($data);
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['model_name' => 'This brand and model already exist for the selected device type.']);
        } catch (QueryException) {
            Log::warning('Device model creation failed.');

            return back()->withInput()->with('operationError', 'The model could not be saved. Try again.');
        }

        return to_route('super-admin.devices.index', ['mode' => 'add', 'selected_type' => $data['device_type_id']])
            ->with('notice', 'Model added. Select it to register a device.');
    }

    private function directory(Request $request, ?Device $selected = null, ?Contractor $company = null): View
    {
        $filters = [];
        $keys = ['q', 'project', 'type', 'model', 'brand', 'department'];
        if (! $company) {
            $keys[] = 'contractor';
        }
        foreach ($keys as $key) {
            $raw = $request->query($key);
            $value = is_string($raw) ? mb_substr(trim($raw), 0, 255) : '';
            if ($value !== '') {
                $filters[$key] = $value;
            }
        }

        $scope = $company ? $this->contractorDevices($request->user(), $company) : Device::query();
        $query = (clone $scope)->with('model.type', 'project.contractor');
        foreach (['project' => 'project_id', 'model' => 'device_model_id'] as $key => $column) {
            if (ctype_digit($filters[$key] ?? '')) {
                $query->where($column, $filters[$key]);
            }
        }
        if (ctype_digit($filters['contractor'] ?? '')) {
            $query->whereHas('project', fn ($project) => $project->where('contractor_id', $filters['contractor']));
        }
        if (ctype_digit($filters['type'] ?? '')) {
            $query->whereHas('model', fn ($model) => $model->where('device_type_id', $filters['type']));
        }
        if (isset($filters['brand'])) {
            $query->whereHas('model', fn ($model) => $model->where('brand', $filters['brand']));
        }
        if (isset($filters['department'])) {
            $query->where('department', $filters['department']);
        }
        if (isset($filters['q'])) {
            $like = '%'.$filters['q'].'%';
            $query->where(function ($search) use ($like): void {
                foreach (['serial_number', 'running_number', 'processor', 'ram', 'hard_disk', 'department', 'recipient_name'] as $column) {
                    $search->orWhereLike($column, $like);
                }
                $search->orWhereHas('model', fn ($model) => $model->whereLike('model_name', $like)->orWhereLike('brand', $like))
                    ->orWhereHas('model.type', fn ($type) => $type->whereLike('name', $like))
                    ->orWhereHas('project', fn ($project) => $project->whereLike('project_title', $like)->orWhereLike('contract_number', $like));
            });
        }

        $routePrefix = $company ? 'contractor.inventory' : 'super-admin.devices';
        $projects = $company ? $this->contractorProjects($request->user(), $company->id) : Project::withTrashed();

        return view('super-admin.devices', [
            'company' => $company,
            'contractor' => $company,
            'routePrefix' => $routePrefix,
            'devices' => $query->latest('created_at')->latest('id')->paginate(10)
                ->withPath(route($routePrefix.'.index'))->appends($filters),
            'filters' => $filters,
            'groupCounts' => Device::groupCounts($scope),
            'types' => DeviceType::orderBy('name')->get(),
            'models' => DeviceModel::orderBy('brand')->orderBy('model_name')->get(),
            'contractors' => $company ? collect() : Contractor::withTrashed()->orderBy('company_name')->get(['id', 'company_name', 'status', 'deleted_at']),
            'projects' => $projects->orderBy('project_title')->get(['id', 'contractor_id', 'project_title', 'contract_number', 'deleted_at']),
            'departments' => (clone $scope)->distinct()->orderBy('department')->pluck('department'),
            'brands' => $company ? DeviceModel::whereIn('id', (clone $scope)->select('device_model_id'))->distinct()->orderBy('brand')->pluck('brand') : null,
            'selected' => $selected,
            'selectedType' => $company ? '' : $request->string('selected_type', '', strict: true)->toString(),
            'mode' => $selected
                ? match ($request->query('mode')) { 'edit' => $company ? 'view' : 'edit', 'delete' => 'delete', default => 'view' }
                : match ($request->query('mode')) { 'add' => 'add', 'model' => $company ? null : 'model', default => null },
        ]);
    }

    private function save(SaveDeviceRequest $request, ?Device $device = null): RedirectResponse
    {
        $data = $request->validated();
        $isContractor = $request instanceof StoreContractorDeviceRequest;
        $failure = $isContractor ? to_route('contractor.inventory.index', ['mode' => 'add']) : back();

        try {
            DB::transaction(function () use ($request, $data, $device, $isContractor): void {
                $account = $isContractor ? $this->lockContractorAccount($request->user()) : null;
                // Serialize the global serial-number check on engines with row locks.
                DeviceType::query()->orderBy('id')->lockForUpdate()->firstOrFail();
                $target = $device ? Device::query()->lockForUpdate()->findOrFail($device->id) : new Device;
                if (! $device) {
                    $project = $account
                        ? $this->lockOwnedProject($account, $data['project_id'])
                        : Project::query()->lockForUpdate()->find($data['project_id']);
                    $contractor = $account ? null : Contractor::query()->lockForUpdate()->find($data['contractor_id']);
                    if (! $project || (! $account && ($project->contractor_id !== $contractor?->id || $contractor?->status !== 'active'))) {
                        throw ValidationException::withMessages(['project_id' => 'Select a live project belonging to the active contractor.']);
                    }
                    $target->forceFill(['project_id' => $project->id, 'created_by' => $request->user()->id]);
                }

                $model = DeviceModel::with('type')->find($data['device_model_id']);
                if (! $model || $model->device_type_id !== (int) $data['device_type_id']) {
                    throw ValidationException::withMessages(['device_model_id' => 'Choose a model for the selected device type.']);
                }

                $fields = Arr::except($data, ['contractor_id', 'project_id', 'device_type_id', 'confirm_duplicate_serial']);
                $missing = [];
                foreach (['processor' => 'Processor', 'ram' => 'RAM', 'hard_disk' => 'Storage'] as $field => $label) {
                    if ($model->type->requires_computer_specs && blank($fields[$field] ?? null)) {
                        $missing[$field] = "$label is required for this device type.";
                    } elseif (! $model->type->requires_computer_specs) {
                        $fields[$field] = null;
                    }
                }
                if ($missing) {
                    throw ValidationException::withMessages($missing);
                }

                $other = Device::withTrashed()->when($target->exists, fn ($query) => $query->whereKeyNot($target->id));
                $runningKey = Device::identifierKey($data['running_number']);
                if ((clone $other)->where('project_id', $target->project_id)->where('running_key', $runningKey)->exists()) {
                    throw ValidationException::withMessages(['running_number' => 'This running number is already reserved for the project.']);
                }
                $serialKey = Device::identifierKey($data['serial_number']);
                $duplicates = $other->where('serial_key', $serialKey);
                if ($account && (clone $duplicates)->whereHas('project', fn ($project) =>
                    $project->where('contractor_id', '!=', $account->contractor_id)
                )->exists()) {
                    throw ValidationException::withMessages(['serial_number' => 'This serial number requires review. Contact Super Admin.']);
                }
                if ($serialKey !== $target->serial_key && empty($data['confirm_duplicate_serial']) && $duplicates->exists()) {
                    throw ValidationException::withMessages(['confirm_duplicate_serial' => 'This serial number matches another device. Confirm the duplicate to continue.']);
                }

                $target->fill($fields)->save();
            }, 3);
        } catch (ValidationException $error) {
            if (! $isContractor) {
                throw $error;
            }

            return $failure->withInput($data)->withErrors($error->errors());
        } catch (UniqueConstraintViolationException) {
            return $failure->withInput()->withErrors(['running_number' => 'This running number is already reserved for the project.']);
        } catch (QueryException) {
            Log::warning('Device save failed.');

            return $failure->withInput()->with('operationError', 'The device could not be saved. Try again.');
        }

        return to_route($isContractor ? 'contractor.inventory.index' : 'super-admin.devices.index')->with('notice', $device ? 'Device updated.' : 'Device registered.');
    }
}
