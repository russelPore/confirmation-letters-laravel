<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // Identity
            $table->string('employee_number')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('gender')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('national_id')->nullable();

            // Employment
            $table->string('position');
            $table->string('department');
            $table->string('grade')->nullable();
            $table->string('employment_type')->default('permanent'); // permanent, contract, casual
            $table->date('hire_date');
            $table->date('probation_end_date')->nullable();
            $table->date('confirmation_date')->nullable();
            $table->string('status')->default('probation'); // probation, confirmed, terminated, suspended

            // Compensation
            $table->decimal('basic_salary', 14, 2)->nullable();
            $table->string('salary_currency', 10)->default('USD');
            $table->string('pay_frequency')->default('monthly'); // monthly, weekly, bi-weekly

            // Company
            $table->string('company_name')->default('Acme Corporation');
            $table->string('company_address')->nullable();
            $table->string('branch')->nullable();
            $table->string('report_to')->nullable(); // Manager name

            // Meta
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'department']);
            $table->index('employee_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
