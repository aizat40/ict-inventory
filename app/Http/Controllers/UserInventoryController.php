<?php

namespace App\Http\Controllers;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\DeviceType;
use App\Models\Project;
use App\Models\User;
use App\Http\Requests\StoreUserDeviceRequest;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserInventoryController
{
    private const SORTS = [
        'registered' => ['devices.created_at', 'desc'],
        'running' => ['devices.running_number', 'asc'],
        'serial' => ['devices.serial_number', 'asc'],
        'type' => ['device_types.name', 'asc'],
        'brand' => ['device_models.brand', 'asc'],
        'project' => ['projects.project_title', 'asc'],
    ];

    public function index(Request $request): View
    {
        return $this->directory($request);
    }

    public function show(Request $request, string $device): View
    {
        return $this->directory($request, $device);
    }

    public function store(StoreUserDeviceRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            DB::transaction(function () use ($request, $data): void {
                // Project Access Management locks the same user before changing grants.
                $account = User::query()->lockForUpdate()->find($request->user()->id);
                abort_unless($account && $account->role === 'user' && $account->disabled_at === null
                    && hash_equals($account->sessionFingerprint(), (string) $request->session()->get(User::ACCESS_SESSION_KEY)), 403);

                DeviceType::query()->orderBy('id')->lockForUpdate()->firstOrFail();
                $project = Project::query()->whereNull('deleted_at')->lockForUpdate()->find($data['project_id']);
                $contractor = $project
                    ? Contractor::query()->whereNull('deleted_at')->lockForUpdate()->find($project->contractor_id)
                    : null;
                $grant = $project && DB::table('user_project_access')->where('user_id', $account->id)
                    ->where('project_id', $project->id)->lockForUpdate()->exists();

                if (! $project || ! $contractor || $contractor->status !== 'active' || ! $grant) {
                    throw ValidationException::withMessages(['project_id' => 'Choose a project currently assigned to your account.']);
                }
                if ((int) $data['contractor_id'] !== (int) $project->contractor_id) {
                    throw ValidationException::withMessages(['contractor_id' => 'Choose the contractor that owns the assigned project.']);
                }

                $model = DeviceModel::query()->whereKey($data['device_model_id'])->first();
                if (! $model || (int) $model->device_type_id !== (int) $data['device_type_id']) {
                    throw ValidationException::withMessages(['device_model_id' => 'Choose a model for the selected device type.']);
                }
                $type = DeviceType::query()->whereKey($model->device_type_id)->firstOrFail();
                $fields = Arr::only($data, ['device_model_id', 'department', 'recipient_name', 'contact_number',
                    'processor', 'ram', 'hard_disk', 'serial_number', 'running_number']);

                if ($type->requires_computer_specs) {
                    $missing = [];
                    foreach (['processor' => 'Processor', 'ram' => 'RAM', 'hard_disk' => 'Storage'] as $field => $label) {
                        if (blank($fields[$field] ?? null)) {
                            $missing[$field] = "$label is required for this device type.";
                        }
                    }
                    if ($missing) {
                        throw ValidationException::withMessages($missing);
                    }
                } else {
                    $fields['processor'] = $fields['ram'] = $fields['hard_disk'] = null;
                }

                $runningKey = Device::identifierKey($fields['running_number']);
                if (Device::withTrashed()->where('project_id', $project->id)->where('running_key', $runningKey)->exists()) {
                    throw ValidationException::withMessages(['running_number' => 'This running number is already reserved for the project.']);
                }

                // The role has no global lookup/confirmation capability; keep conflicts private.
                $serialKey = Device::identifierKey($fields['serial_number']);
                if (Device::withTrashed()->where('serial_key', $serialKey)->exists()) {
                    throw ValidationException::withMessages(['serial_number' => 'This serial number may already be registered. Contact Super Admin for review.']);
                }

                $device = new Device;
                $device->forceFill(['project_id' => $project->id, 'created_by' => $account->id]);
                $device->fill($fields)->save();
            }, 3);
        } catch (ValidationException $error) {
            throw $error;
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['running_number' => 'This running number is already reserved for the project.']);
        } catch (QueryException) {
            Log::warning('Regular user device registration failed.');

            return to_route('user.inventory.index', ['mode' => 'add'])
                ->withInput($data)->with('operationError', 'The device could not be registered. Try again.');
        }

        return to_route('user.inventory.index')->with('notice', 'Device registered.');
    }

    private function directory(Request $request, ?string $device = null): View
    {
        $projects = Project::assignedToRegularUser($request->user());
        $scope = Device::whereIn('devices.project_id', (clone $projects)->select('projects.id'));
        $relations = ['model.type', 'project.contractor:id,company_name'];

        $selected = $device === null ? null : (clone $scope)->with($relations)->whereKey($device)->firstOrFail();
        $filters = [];
        foreach (['q', 'contractor_id', 'project_id', 'type_id', 'model_id', 'brand', 'department', 'sort'] as $key) {
            $value = $request->query($key);
            if (is_string($value) && trim($value) !== '') {
                $filters[$key] = mb_substr(trim($value), 0, 255);
            }
        }

        if ($request->query('project_id') !== null && $request->query('project_id') !== '') {
            $projectId = filter_var($filters['project_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            abort_unless($projectId && (clone $projects)->whereKey($projectId)->exists(), 404);
        }

        $records = (clone $scope)->join('projects', 'projects.id', '=', 'devices.project_id')
            ->join('contractors', 'contractors.id', '=', 'projects.contractor_id')
            ->join('device_models', 'device_models.id', '=', 'devices.device_model_id')
            ->join('device_types', 'device_types.id', '=', 'device_models.device_type_id');
        if (isset($filters['q'])) {
            $like = '%'.$filters['q'].'%';
            $records->where(function ($search) use ($like): void {
                foreach ([
                    'devices.serial_number', 'devices.running_number', 'devices.processor', 'devices.ram',
                    'devices.hard_disk', 'devices.department', 'devices.recipient_name', 'device_types.name',
                    'device_models.brand', 'device_models.model_name', 'projects.project_title', 'projects.contract_number',
                    'projects.agency', 'contractors.company_name',
                ] as $column) {
                    $search->orWhereLike($column, $like);
                }
            });
        }

        foreach (['contractor_id' => 'projects.contractor_id', 'project_id' => 'devices.project_id',
            'type_id' => 'device_types.id', 'model_id' => 'device_models.id',
            'brand' => 'device_models.brand', 'department' => 'devices.department'] as $key => $column) {
            if (isset($filters[$key])) {
                $value = str_ends_with($key, '_id')
                    ? filter_var($filters[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                    : $filters[$key];
                $records->where($column, $value === false ? 0 : $value);
            }
        }

        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'registered'] ?? self::SORTS['registered'];
        $models = DeviceModel::orderBy('brand')->orderBy('model_name')->get();
        $types = DeviceType::orderBy('name')->get();
        $groups = Device::groupCounts($scope);
        $digits = preg_replace('/[^0-9]/', '', $selected?->contact_number ?? '');
        $maskedContact = match (true) {
            $digits === '' => 'Not recorded',
            strlen($digits) <= 4 => '••••',
            default => '•••• '.substr($digits, -4),
        };

        if ($selected) {
            unset($selected->contact_number);
        }

        return view('user.inventory', [
            'records' => $records->select('devices.id', 'devices.project_id', 'devices.device_model_id', 'devices.running_number',
                'devices.serial_number', 'devices.department', 'devices.recipient_name', 'devices.qr_uuid')->with($relations)
                ->orderBy($column, $direction)->orderByDesc('devices.id')->paginate(10)
                ->withPath(route('user.inventory.index'))->appends($filters),
            'filters' => $filters,
            'projects' => (clone $projects)->orderBy('projects.project_title')->get(['projects.id', 'projects.project_title', 'projects.contract_number', 'projects.contractor_id']),
            'companies' => Contractor::whereIn('id', (clone $projects)->select('projects.contractor_id'))->orderBy('company_name')->pluck('company_name', 'id'),
            'types' => $types->pluck('name', 'id'),
            'catalogModels' => $models,
            'typeSpecs' => $types->pluck('requires_computer_specs', 'id'),
            'models' => $models,
            'departments' => (clone $scope)->distinct()->orderBy('department')->pluck('department'),
            'groups' => $groups,
            'total' => (clone $scope)->count(),
            'selected' => $selected,
            'maskedContact' => $maskedContact,
            'mode' => $request->query('mode') === 'add' || $request->session()->has('errors') ? 'add' : null,
            'selectedProject' => $request->query('project_id') ?? old('project_id'),
            'selectedContractor' => $request->query('contractor_id') ?? old('contractor_id'),
        ]);
    }
}
