<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['device_model_id', 'department', 'recipient_name', 'contact_number', 'processor', 'ram', 'hard_disk', 'serial_number', 'running_number'])]
class Device extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (self $device): void {
            $device->qr_uuid = (string) Str::uuid();
        });

        static::updating(function (self $device): void {
            if ($device->isDirty('qr_uuid')) {
                $device->qr_uuid = $device->getRawOriginal('qr_uuid');
            }
        });

        static::saving(function (self $device): void {
            $device->serial_key = self::identifierKey($device->serial_number);
            $device->running_key = self::identifierKey($device->running_number);
        });
    }

    public static function identifierKey(string $value): string
    {
        return hash('sha256', mb_convert_case(trim($value), MB_CASE_FOLD, 'UTF-8'));
    }

    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, ?User $user): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereNull('devices.deleted_at')
            ->whereIn('devices.project_id', Project::visibleTo($user)->select('projects.id'));
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class, 'device_model_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function groupCounts(?\Illuminate\Database\Eloquent\Builder $scope = null): array
    {
        $counts = array_fill_keys(DeviceType::GROUPS, 0);
        $byType = ($scope ? clone $scope : self::query())->join('device_models', 'devices.device_model_id', '=', 'device_models.id')
            ->join('device_types', 'device_models.device_type_id', '=', 'device_types.id')
            ->selectRaw('device_types.catalog_key, count(*) as total')
            ->groupBy('device_types.catalog_key')->pluck('total', 'catalog_key');

        foreach ($byType as $key => $total) {
            if (isset(DeviceType::CATALOG[$key])) {
                $counts[DeviceType::CATALOG[$key][1]] += (int) $total;
            }
        }

        return $counts;
    }
}
