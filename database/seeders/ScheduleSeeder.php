<?php

namespace Database\Seeders;

use App\Models\Schedule;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $schedules = [
            // CS201 - Data Structures (Class ID: 1)
            [
                'class_id' => 1,
                'teacher_id' => 1,
                'day_of_week' => 'monday',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],
            [
                'class_id' => 1,
                'teacher_id' => 1,
                'day_of_week' => 'wednesday',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // CS301 - Database Management (Class ID: 2)
            [
                'class_id' => 2,
                'teacher_id' => 2,
                'day_of_week' => 'tuesday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],
            [
                'class_id' => 2,
                'teacher_id' => 2,
                'day_of_week' => 'thursday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // Web Development (Class ID: 3)
            [
                'class_id' => 3,
                'teacher_id' => 1,
                'day_of_week' => 'friday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // Operating Systems (Class ID: 4)
            [
                'class_id' => 4,
                'teacher_id' => 2,
                'day_of_week' => 'monday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // Computer Networks (Class ID: 5)
            [
                'class_id' => 5,
                'teacher_id' => 2,
                'day_of_week' => 'wednesday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // SE401 - Software Engineering (Class ID: 6)
            [
                'class_id' => 6,
                'teacher_id' => 2,
                'day_of_week' => 'monday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],
            [
                'class_id' => 6,
                'teacher_id' => 2,
                'day_of_week' => 'friday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // Advanced Software Architecture (Class ID: 7)
            [
                'class_id' => 7,
                'teacher_id' => 2,
                'day_of_week' => 'tuesday',
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'late_tolerance' => 20,
                'status' => 'active',
            ],

            // Network Administration (Class ID: 8)
            [
                'class_id' => 8,
                'teacher_id' => 2,
                'day_of_week' => 'thursday',
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // CE301 - Structural Engineering (Class ID: 9)
            [
                'class_id' => 9,
                'teacher_id' => 7,
                'day_of_week' => 'tuesday',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],
            [
                'class_id' => 9,
                'teacher_id' => 7,
                'day_of_week' => 'thursday',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // Construction Management (Class ID: 10)
            [
                'class_id' => 10,
                'teacher_id' => 7,
                'day_of_week' => 'wednesday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // ME201 - Thermodynamics (Class ID: 11)
            [
                'class_id' => 11,
                'teacher_id' => 3,
                'day_of_week' => 'monday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],
            [
                'class_id' => 11,
                'teacher_id' => 3,
                'day_of_week' => 'wednesday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // Fluid Mechanics (Class ID: 12)
            [
                'class_id' => 12,
                'teacher_id' => 3,
                'day_of_week' => 'friday',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // Circuit Analysis (Class ID: 13)
            [
                'class_id' => 13,
                'teacher_id' => 3,
                'day_of_week' => 'tuesday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // BUS301 - Business Strategy (Class ID: 14)
            [
                'class_id' => 14,
                'teacher_id' => 4,
                'day_of_week' => 'tuesday',
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'late_tolerance' => 20,
                'status' => 'active',
            ],
            [
                'class_id' => 14,
                'teacher_id' => 4,
                'day_of_week' => 'thursday',
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'late_tolerance' => 20,
                'status' => 'active',
            ],

            // Marketing Management (Class ID: 15)
            [
                'class_id' => 15,
                'teacher_id' => 4,
                'day_of_week' => 'wednesday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // Strategic Management (Class ID: 16)
            [
                'class_id' => 16,
                'teacher_id' => 4,
                'day_of_week' => 'monday',
                'start_time' => '15:00:00',
                'end_time' => '17:00:00',
                'late_tolerance' => 20,
                'status' => 'active',
            ],

            // ACC201 - Financial Accounting (Class ID: 17)
            [
                'class_id' => 17,
                'teacher_id' => 8,
                'day_of_week' => 'wednesday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],
            [
                'class_id' => 17,
                'teacher_id' => 8,
                'day_of_week' => 'friday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // Managerial Accounting (Class ID: 18)
            [
                'class_id' => 18,
                'teacher_id' => 8,
                'day_of_week' => 'tuesday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // MED101 - Human Anatomy (Class ID: 19)
            [
                'class_id' => 19,
                'teacher_id' => 5,
                'day_of_week' => 'monday',
                'start_time' => '08:00:00',
                'end_time' => '11:00:00',
                'late_tolerance' => 5,
                'status' => 'active',
            ],
            [
                'class_id' => 19,
                'teacher_id' => 5,
                'day_of_week' => 'wednesday',
                'start_time' => '08:00:00',
                'end_time' => '11:00:00',
                'late_tolerance' => 5,
                'status' => 'active',
            ],

            // Physiology (Class ID: 20)
            [
                'class_id' => 20,
                'teacher_id' => 5,
                'day_of_week' => 'friday',
                'start_time' => '08:00:00',
                'end_time' => '11:00:00',
                'late_tolerance' => 5,
                'status' => 'active',
            ],

            // Fundamentals of Nursing (Class ID: 21)
            [
                'class_id' => 21,
                'teacher_id' => 5,
                'day_of_week' => 'tuesday',
                'start_time' => '13:00:00',
                'end_time' => '16:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // ENG301 - Modern American Literature (Class ID: 22)
            [
                'class_id' => 22,
                'teacher_id' => 6,
                'day_of_week' => 'tuesday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],
            [
                'class_id' => 22,
                'teacher_id' => 6,
                'day_of_week' => 'thursday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // Creative Writing (Class ID: 23)
            [
                'class_id' => 23,
                'teacher_id' => 6,
                'day_of_week' => 'wednesday',
                'start_time' => '15:00:00',
                'end_time' => '17:00:00',
                'late_tolerance' => 20,
                'status' => 'active',
            ],

            // Drawing Fundamentals (Class ID: 24)
            [
                'class_id' => 24,
                'teacher_id' => 6,
                'day_of_week' => 'monday',
                'start_time' => '14:00:00',
                'end_time' => '17:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // Digital Design (Class ID: 25)
            [
                'class_id' => 25,
                'teacher_id' => 6,
                'day_of_week' => 'friday',
                'start_time' => '14:00:00',
                'end_time' => '17:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],
        ];

        foreach ($schedules as $schedule) {
            Schedule::create($schedule);
        }
    }
}
