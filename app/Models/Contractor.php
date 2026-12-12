<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['company_name', 'registration_number', 'address', 'contact_person', 'contact_number', 'email', 'status'])]
class Contractor extends Model
{
    use SoftDeletes;

    public const STATUSES = ['active', 'inactive'];

    public function devices(): HasManyThrough
    {
        return $this->hasManyThrough(Device::class, Project::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Project, $this> */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $contractor): void {
            foreach (['company_name', 'registration_number'] as $field) {
                $value = self::normalize($contractor->{$field});
                $contractor->{$field} = $value;
                $contractor->{$field.'_key'} = $value === null ? null : self::identityKey($value);
            }
        });
    }

    public static function normalize(?string $value): ?string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value ?? ''));

        return $value === '' ? null : $value;
    }

    public static function identityKey(string $value): string
    {
        return hash('sha256', mb_convert_case(self::normalize($value) ?? '', MB_CASE_FOLD, 'UTF-8'));
    }
}
