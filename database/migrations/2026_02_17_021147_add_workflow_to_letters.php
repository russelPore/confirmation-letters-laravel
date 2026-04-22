<?php
// File: database/migrations/2024_01_01_000006_add_workflow_to_letters.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('confirmation_letters', function (Blueprint $table) {
            // Workflow states
            $table->string('workflow_status')->default('draft')->after('status');
            // Workflow: draft | pending_review | approved | rejected | signed | cancelled
            
            $table->foreignId('reviewer_id')->nullable()->after('generated_by')
                  ->constrained('users')->nullOnDelete();
            $table->foreignId('approver_id')->nullable()->after('reviewer_id')
                  ->constrained('users')->nullOnDelete();
            $table->foreignId('signer_id')->nullable()->after('approver_id')
                  ->constrained('users')->nullOnDelete();
            
            $table->timestamp('submitted_for_review_at')->nullable()->after('generated_at');
            $table->timestamp('reviewed_at')->nullable()->after('submitted_for_review_at');
            $table->timestamp('approved_at')->nullable()->after('reviewed_at');
            $table->timestamp('signed_at')->nullable()->after('approved_at');
            $table->timestamp('rejected_at')->nullable()->after('signed_at');
            
            $table->text('review_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            
            // Digital signature
            $table->string('signature_path')->nullable();
            $table->string('signature_hash')->nullable(); // For verification
            $table->string('signature_method')->nullable(); // uploaded | drawn | typed
            
            $table->index(['workflow_status', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::table('confirmation_letters', function (Blueprint $table) {
            $table->dropForeign(['reviewer_id']);
            $table->dropForeign(['approver_id']);
            $table->dropForeign(['signer_id']);
            
            $table->dropColumn([
                'workflow_status', 'reviewer_id', 'approver_id', 'signer_id',
                'submitted_for_review_at', 'reviewed_at', 'approved_at', 'signed_at', 'rejected_at',
                'review_notes', 'rejection_reason',
                'signature_path', 'signature_hash', 'signature_method'
            ]);
        });
    }
};