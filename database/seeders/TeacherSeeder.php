<?php

namespace Database\Seeders;

use App\Models\Teacher;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TeacherSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teachers = [
            [
                'name' => 'Dr. Sarah Johnson',
                'email' => 'sarah.johnson@university.edu',
                'phone' => '+1-555-0101',
                'bio' => 'PhD in Computer Science with 15 years of teaching experience. Specializes in algorithms and data structures.',
            ],
            [
                'name' => 'Prof. Michael Chen',
                'email' => 'michael.chen@university.edu',
                'phone' => '+1-555-0102',
                'bio' => 'Expert in database systems and software architecture. Published author of several CS textbooks.',
            ],
            [
                'name' => 'Dr. Emily Rodriguez',
                'email' => 'emily.rodriguez@university.edu',
                'phone' => '+1-555-0103',
                'bio' => 'Mechanical engineering professor specializing in thermodynamics and fluid mechanics.',
            ],
            [
                'name' => 'Prof. David Kim',
                'email' => 'david.kim@university.edu',
                'phone' => '+1-555-0104',
                'bio' => 'Business strategy and entrepreneurship expert. Former Fortune 500 executive.',
            ],
            [
                'name' => 'Dr. Lisa Anderson',
                'email' => 'lisa.anderson@university.edu',
                'phone' => '+1-555-0105',
                'bio' => 'Clinical medicine professor with 20 years of medical practice experience.',
            ],
            [
                'name' => 'Prof. James Taylor',
                'email' => 'james.taylor@university.edu',
                'phone' => '+1-555-0106',
                'bio' => 'English literature specialist focusing on modern American fiction.',
            ],
            [
                'name' => 'Dr. Maria Garcia',
                'email' => 'maria.garcia@university.edu',
                'phone' => '+1-555-0107',
                'bio' => 'Civil engineering professor with expertise in structural analysis.',
            ],
            [
                'name' => 'Prof. Robert Wilson',
                'email' => 'robert.wilson@university.edu',
                'phone' => '+1-555-0108',
                'bio' => 'Accounting and finance professor, CPA with industry experience.',
            ],
        ];

        foreach ($teachers as $teacher) {
            Teacher::create($teacher);
        }
    }
}
