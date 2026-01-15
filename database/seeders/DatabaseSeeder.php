<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            MajorSeeder::class,
            ProgramSeeder::class,
            SubjectSeeder::class,
            TeacherSeeder::class,
            GenerationSeeder::class,
            ClassSeeder::class,
            ScheduleSeeder::class,
        ]);
    }
}
