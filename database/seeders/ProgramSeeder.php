<?php

namespace Database\Seeders;

use App\Models\Program;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProgramSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $programs = [
            // Computer Science Programs
            ['major_id' => 1, 'name' => 'Bachelor of Computer Science', 'description' => 'Undergraduate program in computer science fundamentals.'],
            ['major_id' => 1, 'name' => 'Master of Software Engineering', 'description' => 'Graduate program focusing on software development and engineering.'],
            ['major_id' => 1, 'name' => 'Bachelor of Information Technology', 'description' => 'IT infrastructure and systems management.'],
            
            // Engineering Programs
            ['major_id' => 2, 'name' => 'Bachelor of Civil Engineering', 'description' => 'Design and construction of infrastructure.'],
            ['major_id' => 2, 'name' => 'Bachelor of Mechanical Engineering', 'description' => 'Study of mechanical systems and thermodynamics.'],
            ['major_id' => 2, 'name' => 'Bachelor of Electrical Engineering', 'description' => 'Electronics and electrical systems.'],
            
            // Business Administration Programs
            ['major_id' => 3, 'name' => 'Bachelor of Business Administration', 'description' => 'General business management and operations.'],
            ['major_id' => 3, 'name' => 'Master of Business Administration (MBA)', 'description' => 'Advanced business leadership and strategy.'],
            ['major_id' => 3, 'name' => 'Bachelor of Accounting', 'description' => 'Financial accounting and auditing.'],
            
            // Medicine Programs
            ['major_id' => 4, 'name' => 'Doctor of Medicine (MD)', 'description' => 'Professional medical degree for physicians.'],
            ['major_id' => 4, 'name' => 'Bachelor of Nursing', 'description' => 'Patient care and nursing practice.'],
            
            // Arts & Humanities Programs
            ['major_id' => 5, 'name' => 'Bachelor of Arts in English', 'description' => 'Literature and creative writing.'],
            ['major_id' => 5, 'name' => 'Bachelor of Fine Arts', 'description' => 'Visual arts and design.'],
        ];

        foreach ($programs as $program) {
            Program::create($program);
        }
    }
}
