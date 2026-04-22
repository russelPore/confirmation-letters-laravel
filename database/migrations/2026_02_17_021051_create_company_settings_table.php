<?php
// File: database/migrations/2024_01_01_000005_create_company_settings_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('company_legal_name')->nullable();
            $table->string('registration_number')->nullable();
            $table->string('tax_number')->nullable();
            $table->text('address');
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('country')->default('South Africa');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();

            // Branding
            $table->string('logo_path')->nullable();
            $table->string('header_image_path')->nullable();
            $table->string('primary_color')->default('#1e3a5f');
            $table->string('secondary_color')->default('#3b82f6');

            // Letter defaults
            $table->text('letter_header_html')->nullable();
            $table->text('letter_footer_html')->nullable();
            $table->string('default_signatory_name')->nullable();
            $table->string('default_signatory_title')->nullable();
            $table->string('default_signature_path')->nullable();

            $table->timestamps();
        });

        // Insert default settings
        DB::table('company_settings')->insert([
            'company_name' => 'Acme Corporation',
            'address' => '123 Business Park, Johannesburg',
            'country' => 'South Africa',
            'phone' => '+27 11 123 4567',
            'email' => 'hr@acmecorp.com',
            'primary_color' => '#1e3a5f',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
