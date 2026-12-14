<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $this->changeSchema(fn () => $this->addAssetIdentifiers());
    }

    private function addAssetIdentifiers(): void
    {
        Schema::table('devices', fn (Blueprint $table) => $table->uuid('qr_uuid')->nullable());
        Schema::table('devices', fn (Blueprint $table) => $table->unique('qr_uuid'));

        DB::table('devices')->whereNull('qr_uuid')->select('id')->chunkById(500, function ($devices): void {
            foreach ($devices as $device) {
                do {
                    $uuid = (string) Str::uuid();
                } while (DB::table('devices')->where('qr_uuid', $uuid)->exists());

                DB::table('devices')->where('id', $device->id)->whereNull('qr_uuid')->update(['qr_uuid' => $uuid]);
            }
        });

        if (DB::table('devices')->whereNull('qr_uuid')->exists()) {
            throw new RuntimeException('Device QR backfill did not complete.');
        }

        Schema::table('devices', fn (Blueprint $table) => $table->uuid('qr_uuid')->nullable(false)->change());
    }

    public function down(): void
    {
        $this->changeSchema(function (): void {
            Schema::table('devices', fn (Blueprint $table) => $table->dropUnique(['qr_uuid']));
            Schema::table('devices', fn (Blueprint $table) => $table->dropColumn('qr_uuid'));
        });
    }

    private function changeSchema(Closure $change): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::transaction($change);

            return;
        }

        $change();
    }
};
