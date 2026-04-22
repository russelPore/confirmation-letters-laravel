<?php
// File: database/migrations/2024_01_02_000001_remove_company_fields_from_employees.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Remove company-specific columns - now from company_settings table
            $table->dropColumn(['company_name', 'company_address']);
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('company_name')->default('Acme Corporation');
            $table->string('company_address')->nullable();
        });
    }
};
