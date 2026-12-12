<?php

namespace Database\Seeders;

use App\Models\DeviceModel;
use App\Models\DeviceType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeviceModelSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (['laptop-low' => 'Latitude 5430', 'laptop-high' => 'Precision 3470', 'pc-low' => 'OptiPlex 3000', 'pc-high' => 'OptiPlex 5000'] as $key => $name) {
                if (DeviceModel::where('seed_key', $key)->exists()) {
                    continue;
                }
                $type = DeviceType::where('catalog_key', $key)->firstOrFail();
                $model = $type->models()->where('identity_key', DeviceModel::identityKey('Dell', $name))->first()
                    ?? $type->models()->make(['brand' => 'Dell', 'model_name' => $name]);
                $model->forceFill(['seed_key' => $key])->save();
            }
        });
    }
}
