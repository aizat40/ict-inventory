<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('catalog_key', 40)->unique();
            $table->boolean('requires_computer_specs');
            $table->timestamps();
        });

        Schema::create('device_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_type_id')->constrained()->restrictOnDelete();
            $table->string('brand', 100);
            $table->string('model_name', 150);
            $table->string('identity_key', 64);
            $table->string('seed_key', 40)->nullable()->unique();
            $table->unique(['device_type_id', 'identity_key']);
            $table->index(['brand', 'model_name']);
            $table->timestamps();
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('device_model_id')->constrained()->restrictOnDelete();
            $table->string('department', 255);
            $table->string('recipient_name', 255);
            $table->string('contact_number', 30);
            $table->string('processor', 150)->nullable();
            $table->string('ram', 100)->nullable();
            $table->string('hard_disk', 150)->nullable();
            $table->string('serial_number', 150);
            $table->string('running_number', 100);
            $table->string('serial_key', 64)->index();
            $table->string('running_key', 64);
            $table->unique(['project_id', 'running_key']);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['device_model_id', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
        Schema::dropIfExists('device_models');
        Schema::dropIfExists('device_types');
    }
};
