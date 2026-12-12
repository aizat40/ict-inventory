<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contractor_id')->constrained('contractors')->restrictOnDelete();
            $table->text('project_title');
            $table->string('contract_number', 150);
            $table->string('agency', 255);
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('contract_number');
            $table->index('created_at');
            $table->index('agency');
            $table->unique(['contractor_id', 'contract_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
