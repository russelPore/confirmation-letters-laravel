<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('letter_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_id')->unique();
            $table->foreignId('template_id')->constrained('letter_templates')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('signature_id')->nullable()->constrained('signatures')->nullOnDelete();

            $table->string('name');
            $table->string('status')->default('pending'); // pending, processing, completed, failed
            $table->integer('total_count')->default(0);
            $table->integer('processed_count')->default(0);
            $table->integer('failed_count')->default(0);

            $table->json('employee_ids');         // array of IDs in this batch
            $table->json('options')->nullable();  // extra generation options

            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('error_log')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_batches');
    }
};
