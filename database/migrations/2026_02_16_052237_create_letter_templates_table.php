<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('letter_templates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('category')->default('confirmation');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);

            // Page settings
            $table->string('page_size')->default('A4');
            $table->string('orientation')->default('portrait');
            $table->json('margins')->nullable();

            // Styling
            $table->string('font_family')->default('DejaVu Sans');
            $table->string('font_size')->default('12');
            $table->string('line_height')->default('1.6');

            // Template Content
            $table->longText('content'); // ✅ renamed from html_content

            // Drag & drop blocks
            $table->json('components')->nullable(); // ✅ renamed from blocks

            // Placeholder list
            $table->json('placeholders')->nullable();

            $table->integer('version')->default(1);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_templates');
    }
};
