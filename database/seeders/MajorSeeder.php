<?php

namespace Database\Seeders;

use App\Models\Major;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MajorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $majors = [
            [
                'name' => 'Computer Science',
                'description' => 'Study of computation, information processing, and the design of computer systems.',
            ],
            [
                'name' => 'Engineering',
                'description' => 'Application of scientific and mathematical principles to design and build structures, machines, and systems.',
            ],
            [
                'name' => 'Business Administration',
                'description' => 'Study of business operations, management, finance, and organizational behavior.',
            ],
            [
                'name' => 'Medicine',
                'description' => 'Study of health, diseases, and medical treatment of patients.',
            ],
            [
                'name' => 'Arts & Humanities',
                'description' => 'Study of human culture, including literature, philosophy, history, and the arts.',
            ],
        ];

        foreach ($majors as $major) {
            Major::create($major);
        }
    }
}
