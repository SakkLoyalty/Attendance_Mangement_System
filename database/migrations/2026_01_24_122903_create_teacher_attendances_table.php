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
        Schema::create('teacher_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->date('date');
            $table->time('check_in_time');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->enum('status', ['present', 'late', 'absent'])->default('present');
            $table->boolean('is_valid_location')->default(true);
            $table->integer('distance_from_class')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Unique constraint: one attendance per teacher per schedule per date
            $table->unique(['schedule_id', 'teacher_id', 'date']);
            
            // Index for faster queries
            $table->index(['teacher_id', 'date']);
            $table->index(['schedule_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_attendances');
    }
};
