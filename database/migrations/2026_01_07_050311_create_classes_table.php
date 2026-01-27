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
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('generation_id')->constrained()->onDelete('cascade');
            $table->integer('year_level')->comment('Academic year level: 1, 2, 3, 4');
            $table->string('name');
            $table->string('code')->unique();
            $table->string('room')->nullable();
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->integer('radius')->default(50);
            $table->date('start_date')->after('radius');
            $table->date('end_date')->after('start_date');
            $table->enum('status', ['upcoming', 'active', 'completed', 'cancelled'])->default('upcoming')->after('end_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
