<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contractors', function (Blueprint $table) {
            $table->id();
            $table->string('company_name', 255);
            $table->string('registration_number', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('contact_person', 255)->nullable();
            $table->string('contact_number', 30)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
            $table->string('company_name_key', 64)->unique();
            $table->string('registration_number_key', 64)->nullable()->unique();
            $table->string('seed_key', 40)->nullable()->unique();
            $table->index(['deleted_at', 'status', 'company_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contractors');
    }
};
