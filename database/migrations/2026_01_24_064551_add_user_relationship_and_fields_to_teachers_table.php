<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            // Check if user_id column doesn't exist before adding
            if (!Schema::hasColumn('teachers', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->onDelete('cascade');
            }
            
            // Check if address column doesn't exist before adding
            if (!Schema::hasColumn('teachers', 'address')) {
                $table->string('address')->nullable()->after('phone');
            }
            
            // Check if bio column doesn't exist before adding
            if (!Schema::hasColumn('teachers', 'bio')) {
                $table->text('bio')->nullable()->after('address');
            }
            
            // Check if status column doesn't exist before adding
            if (!Schema::hasColumn('teachers', 'status')) {
                $table->enum('status', ['active', 'inactive'])->default('active')->after('bio');
            }
        });
        
        // Check if email unique constraint doesn't exist before adding
        $uniqueExists = DB::select(
            "SELECT constraint_name 
             FROM information_schema.table_constraints 
             WHERE table_name = 'teachers' 
             AND constraint_name = 'teachers_email_unique'"
        );
        
        if (empty($uniqueExists)) {
            DB::statement('ALTER TABLE teachers ADD CONSTRAINT teachers_email_unique UNIQUE (email)');
        }
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            // Drop foreign key first
            if (Schema::hasColumn('teachers', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            }
            
            // Drop other columns
            $columns = ['address', 'bio', 'status'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('teachers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
        
        // Drop unique constraint if exists
        DB::statement('ALTER TABLE teachers DROP CONSTRAINT IF EXISTS teachers_email_unique');
    }
};