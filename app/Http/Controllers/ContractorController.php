<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveContractorRequest;
use App\Models\Contractor;
use App\Models\Project;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ContractorController
{
    public function index(Request $request): View
    {
        return $this->directory($request);
    }

    public function show(Request $request, Contractor $contractor): View
    {
        return $this->directory($request, $contractor);
    }

    public function store(SaveContractorRequest $request): RedirectResponse
    {
        return $this->save($request, new Contractor);
    }

    public function update(SaveContractorRequest $request, Contractor $contractor): RedirectResponse
    {
        return $this->save($request, $contractor);
    }

    public function destroy(Contractor $contractor): RedirectResponse
    {
        try {
            $deleted = DB::transaction(function () use ($contractor): bool {
                $record = Contractor::query()->lockForUpdate()->findOrFail($contractor->id);

                return ! $record->users()->exists()
                    && ! Project::withTrashed()->where('contractor_id', $record->getKey())->exists()
                    && $record->delete();
            }, 3);
            if (! $deleted) {
                return back()->with('operationError', 'Reassign dependent user accounts and project records before deleting this contractor.');
            }
        } catch (QueryException) {
            Log::warning('Contractor deletion failed.');

            return back()->with('operationError', 'The contractor could not be deleted. Please try again.');
        }

        return to_route('super-admin.contractors.index')->with('notice', 'Contractor deleted successfully.');
    }

    private function directory(Request $request, ?Contractor $selected = null): View
    {
        $term = mb_substr(trim($request->string('q', '', strict: true)->toString()), 0, 255);
        $status = $request->string('status', '', strict: true)->toString();
        $status = in_array($status, Contractor::STATUSES, true) ? $status : '';

        $counts = Contractor::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $query = Contractor::query()->withCount('projects')->orderBy('company_name')->orderBy('id');
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($term !== '') {
            $query->where(function ($search) use ($term): void {
                foreach (['company_name', 'registration_number', 'contact_person', 'email'] as $field) {
                    $search->orWhereLike($field, '%'.$term.'%');
                }
            });
        }

        return view('super-admin.contractors', [
            'contractors' => $query->paginate(10)->appends(['q' => $term, 'status' => $status]),
            'totals' => ['total' => $counts->sum(), 'active' => $counts['active'] ?? 0, 'inactive' => $counts['inactive'] ?? 0],
            'selected' => $selected,
            'selectedProjects' => $selected?->projects()->count(),
            'term' => $term,
            'status' => $status,
            'mode' => $selected
                ? match ($request->query('mode')) {
                    'edit' => 'edit', 'delete' => 'delete', default => 'view'
                }
                : ($request->query('mode') === 'add' ? 'add' : null),
        ]);
    }

    private function save(SaveContractorRequest $request, Contractor $contractor): RedirectResponse
    {
        $editing = $contractor->exists;
        try {
            $contractor->fill($request->validated())->save();
        } catch (UniqueConstraintViolationException $exception) {
            $field = str_contains($exception->getMessage(), 'registration_number_key') ? 'registration_number' : 'company_name';

            return back()->withInput()->withErrors([$field => 'This value is already reserved by a contractor record.']);
        } catch (QueryException) {
            Log::warning('Contractor save failed.');

            return back()->withInput()->with('operationError', 'The contractor could not be saved. Please try again.');
        }

        return to_route('super-admin.contractors.index')
            ->with('notice', $editing ? 'Contractor updated successfully.' : 'Contractor created successfully.');
    }
}
