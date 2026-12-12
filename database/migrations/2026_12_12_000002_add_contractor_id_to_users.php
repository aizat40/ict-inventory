<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::transaction(function (): void {
                DB::statement('ALTER TABLE users ADD COLUMN contractor_id INTEGER REFERENCES contractors(id) ON DELETE RESTRICT');
                Schema::table('users', fn (Blueprint $table) => $table->index('contractor_id'));
            });

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('contractor_id')->nullable()->constrained()->restrictOnDelete();
            $table->index('contractor_id');
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::transaction(function (): void {
                Schema::table('users', fn (Blueprint $table) => $table->dropIndex(['contractor_id']));
                DB::statement('ALTER TABLE users DROP COLUMN contractor_id');
            });

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['contractor_id']);
            $table->dropConstrainedForeignId('contractor_id');
        });
    }
};
