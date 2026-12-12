<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveDeviceRequest;
use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\DeviceType;
use App\Models\Project;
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

    private function directory(Request $request, ?Device $selected = null): View
    {
        $filters = [];
        foreach (['q', 'contractor', 'project', 'type', 'model', 'brand', 'department'] as $key) {
            $value = mb_substr(trim($request->string($key, '', strict: true)->toString()), 0, 255);
            if ($value !== '') {
                $filters[$key] = $value;
            }
        }

        $query = Device::query()->with('model.type', 'project.contractor');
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
                    ->orWhereHas('project', fn ($project) => $project->whereLike('project_title', $like)->orWhereLike('contract_number', $like));
            });
        }

        return view('super-admin.devices', [
            'devices' => $query->latest('created_at')->latest('id')->paginate(10)->appends($filters),
            'filters' => $filters,
            'groupCounts' => Device::groupCounts(),
            'types' => DeviceType::orderBy('name')->get(),
            'models' => DeviceModel::orderBy('brand')->orderBy('model_name')->get(),
            'contractors' => Contractor::withTrashed()->orderBy('company_name')->get(['id', 'company_name', 'status', 'deleted_at']),
            'projects' => Project::withTrashed()->orderBy('project_title')->get(['id', 'contractor_id', 'project_title', 'contract_number', 'deleted_at']),
            'departments' => Device::distinct()->orderBy('department')->pluck('department'),
            'selected' => $selected,
            'selectedType' => $request->string('selected_type', '', strict: true)->toString(),
            'mode' => $selected
                ? match ($request->query('mode')) { 'edit' => 'edit', 'delete' => 'delete', default => 'view' }
                : match ($request->query('mode')) { 'add' => 'add', 'model' => 'model', default => null },
        ]);
    }

    private function save(SaveDeviceRequest $request, ?Device $device = null): RedirectResponse
    {
        $data = $request->validated();

        try {
            DB::transaction(function () use ($request, $data, $device): void {
                // Serialize the global serial-number check on engines with row locks.
                DeviceType::query()->orderBy('id')->lockForUpdate()->firstOrFail();
                $target = $device ? Device::query()->lockForUpdate()->findOrFail($device->id) : new Device;
                if (! $device) {
                    $project = Project::query()->lockForUpdate()->find($data['project_id']);
                    $contractor = Contractor::query()->lockForUpdate()->find($data['contractor_id']);
                    if (! $project || $project->contractor_id !== $contractor?->id || $contractor?->status !== 'active') {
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
                if ($serialKey !== $target->serial_key && empty($data['confirm_duplicate_serial']) && $other->where('serial_key', $serialKey)->exists()) {
                    throw ValidationException::withMessages(['confirm_duplicate_serial' => 'This serial number matches another device. Confirm the duplicate to continue.']);
                }

                $target->fill($fields)->save();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['running_number' => 'This running number is already reserved for the project.']);
        } catch (QueryException) {
            Log::warning('Device save failed.');

            return back()->withInput()->with('operationError', 'The device could not be saved. Try again.');
        }

        return to_route('super-admin.devices.index')->with('notice', $device ? 'Device updated.' : 'Device registered.');
    }
}
