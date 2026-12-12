<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

#[Fillable(['contractor_id', 'project_title', 'contract_number', 'agency'])]
class Project extends Model
{
    use SoftDeletes;

    /**
     * The future inventory and access tables do not exist yet, so dependent
     * records are counted through Schema::hasTable instead of Eloquent
     * relationships. Add the relationships when those migrations are approved.
     */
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

    /** Dependent device records, or null when the inventory table is absent. */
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
