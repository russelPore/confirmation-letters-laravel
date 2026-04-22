<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('confirmation_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('letter_templates')->nullOnDelete();
            $table->foreignId('generated_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('signature_id')->nullable()->constrained('signatures')->nullOnDelete();

            $table->string('reference_number')->unique();
            $table->string('subject');

            // Sender info
            $table->string('sender_name');
            $table->string('sender_title')->nullable();
            $table->string('sender_email')->nullable();
            $table->string('sender_company');
            $table->string('sender_address')->nullable();

            // Recipient info
            $table->string('recipient_name');
            $table->string('recipient_title')->nullable();
            $table->string('recipient_address')->nullable();
            $table->string('recipient_email')->nullable();

            // Dates
            $table->date('letter_date');
            $table->date('effective_date')->nullable();
            $table->date('last_viewed_at')->nullable();

            // Content
            $table->longText('html_content');
            $table->longText('final_html')->nullable();
            $table->json('placeholders_data')->nullable();

            // Status
            $table->string('status')->default('draft');
            $table->boolean('needs_update')->default(false);
            $table->text('needs_update_reason')->nullable();

            // File
            $table->string('pdf_path')->nullable();
            $table->string('pdf_disk')->default('local');
            $table->timestamp('generated_at')->nullable();

            // Batch info
            $table->string('batch_id')->nullable()->index();
            $table->timestamp('sent_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->json('extra_fields')->nullable();
            $table->longText('content')->nullable();
            $table->boolean('is_batch')->default(false);


            $table->index(['employee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letters');
    }
};
