<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('confirmation_letters', function (Blueprint $table) {
            $table->string('file_path')->nullable()->after('content');
            $table->string('file_disk')->default('local')->after('file_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('confirmation_letters', function (Blueprint $table) {
            $table->dropColumn('file_path');
            $table->dropColumn('file_disk');
        });
    }
};
