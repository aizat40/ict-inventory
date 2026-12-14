<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

#[Fillable(['contractor_id', 'project_title', 'contract_number', 'agency'])]
class Project extends Model
{
    use SoftDeletes;

    // Dependency checks include archived devices and support staged migrations.
    public const DEVICE_TABLE = 'devices';

    public const ACCESS_TABLE = 'user_project_access';

    /** @return BelongsTo<Contractor, $this> */
    public function contractor(): BelongsTo
    {
        return $this->belongsTo(Contractor::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignedUsers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, self::ACCESS_TABLE)->withPivot('assigned_by')->withTimestamps();
    }

    public function scopeEligibleForAssignment(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereNull('projects.deleted_at')->whereHas('contractor', fn ($contractor) => $contractor->whereNull('contractors.deleted_at')->where('status', 'active'));
    }

    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, ?User $user): \Illuminate\Database\Eloquent\Builder
    {
        $account = $user?->exists ? User::find($user->id) : null;
        if (!$account || $account->disabled_at !== null) {
            return $query->whereRaw('1 = 0');
        }

        return match ($account->role) {
            'super_admin' => $query,
            'contractor_admin' => $account->contractor_id
                ? $query->eligibleForAssignment()->where('projects.contractor_id', $account->contractor_id)
                : $query->whereRaw('1 = 0'),
            'user' => $query->assignedToRegularUser($account),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function scopeAssignedToRegularUser(\Illuminate\Database\Eloquent\Builder $query, User $account): \Illuminate\Database\Eloquent\Builder
    {
        return $query->eligibleForAssignment()->whereHas('assignedUsers', fn ($users) => $users
            ->whereKey($account->id)->where('users.role', 'user')->whereNull('users.disabled_at'));
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public static function contractNumberExists(int $contractorId, string $number, ?self $excluding = null): bool
    {
        $query = self::withTrashed()->where('contractor_id', $contractorId)
            ->whereRaw('LOWER(contract_number) = ?', [self::contractKey($number)]);
        if ($excluding !== null) {
            $query->whereKeyNot($excluding->getKey());
        }

        return $query->exists();
    }

    public function hasDependentRecords(): bool
    {
        return (self::deviceCount($this->getKey()) ?? 0) > 0
            || (self::accessCount($this->getKey()) ?? 0) > 0;
    }

    /** Count all dependent records, including archived devices. */
    public static function deviceCount(int $projectId): ?int
    {
        if (! Schema::hasTable(self::DEVICE_TABLE)) {
            return null;
        }

        return (int) Schema::getConnection()->table(self::DEVICE_TABLE)->where('project_id', $projectId)->count();
    }

    /** Dependent project-access assignments, or null when the table is absent. */
    public static function accessCount(int $projectId): ?int
    {
        if (! Schema::hasTable(self::ACCESS_TABLE)) {
            return null;
        }

        return (int) Schema::getConnection()->table(self::ACCESS_TABLE)->where('project_id', $projectId)->count();
    }

    /**
     * Normalize an agency label for distinct counts and grouping. The
     * display value keeps its original spacing and punctuation.
     */
    public static function agencyKey(string $agency): string
    {
        return mb_convert_case(trim(preg_replace('/\s+/u', ' ', $agency)), MB_CASE_FOLD, 'UTF-8');
    }

    public static function normalizeTitle(?string $title): ?string
    {
        $title = trim((string) $title);

        return $title === '' ? null : $title;
    }

    /**
     * Contract numbers keep their original punctuation and leading zeros.
     * Comparison trims surrounding whitespace and ignores letter case so
     * behavior is identical on SQLite and MySQL indexes.
     */
    public static function contractKey(string $value): string
    {
        return mb_convert_case(trim($value), MB_CASE_FOLD, 'UTF-8');
    }
}
