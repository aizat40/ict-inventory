<?php

namespace Database\Seeders;

use App\Models\Contractor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContractorSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach ([
                'i-ariz-protection' => 'I Ariz Protection Sdn Bhd',
                'ariz-digital' => 'Ariz Digital Sdn Bhd',
                'aimr-development' => 'AIMR Development Sdn Bhd',
                'maybyte' => 'Maybyte Sdn Bhd',
            ] as $key => $name) {
                if (Contractor::withTrashed()->where('seed_key', $key)->exists()) {
                    continue;
                }

                $contractor = Contractor::withTrashed()->where('company_name_key', Contractor::identityKey($name))->first();
                $contractor ??= new Contractor(['company_name' => $name, 'status' => 'active']);
                if ($contractor->seed_key === null) {
                    $contractor->forceFill(['seed_key' => $key])->save();
                }
            }
        });
    }
}
