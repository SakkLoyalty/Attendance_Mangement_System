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
        Schema::create('generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->onDelete('cascade');
            $table->integer('year')->comment('Academic year (e.g., 2026, 2027)');
            $table->integer('generation_number')->comment('Generation number for this program (e.g., 1, 2, 3, ...)');
            $table->string('name')->nullable()->comment('Optional name (e.g., "Batch 2026", "Cohort A")');
            $table->enum('status', ['active', 'inactive', 'graduated'])->default('active');
            $table->timestamps();

            // Ensure unique combination of program + year
            $table->unique(['program_id', 'year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('generations');
    }
};
