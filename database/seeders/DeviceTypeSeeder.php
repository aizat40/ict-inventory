<?php

namespace Database\Seeders;

use App\Models\DeviceType;
use Illuminate\Database\Seeder;

class DeviceTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DeviceType::CATALOG as $key => [$name, , $requiresSpecs]) {
            DeviceType::firstOrCreate(['catalog_key' => $key], ['name' => $name, 'requires_computer_specs' => $requiresSpecs]);
        }
    }
}
