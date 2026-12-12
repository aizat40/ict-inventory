<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['device_type_id', 'brand', 'model_name'])]
class DeviceModel extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            $model->identity_key = self::identityKey($model->brand, $model->model_name);
        });
    }

    public static function identityKey(string $brand, string $name): string
    {
        return hash('sha256', serialize([Contractor::identityKey($brand), Contractor::identityKey($name)]));
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class, 'device_type_id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }
}
