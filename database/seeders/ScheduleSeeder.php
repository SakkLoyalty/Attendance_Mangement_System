<?php

namespace Database\Seeders;

use App\Models\Schedule;
use App\Models\Subject;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get subjects by code for reliable reference
        $subjects = Subject::all()->keyBy('code');

        $schedules = [
            // CS201 - Data Structures
            [
                'class_id' => 1,
                'subject_id' => $subjects['CS201']->id ?? null,
                'teacher_id' => 1,
                'day_of_week' => 'monday',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],
            [
                'class_id' => 1,
                'subject_id' => $subjects['CS201']->id ?? null,
                'teacher_id' => 1,
                'day_of_week' => 'wednesday',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // CS301 - Database Management
            [
                'class_id' => 2,
                'subject_id' => $subjects['CS301']->id ?? null,
                'teacher_id' => 2,
                'day_of_week' => 'tuesday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],
            [
                'class_id' => 2,
                'subject_id' => $subjects['CS301']->id ?? null,
                'teacher_id' => 2,
                'day_of_week' => 'thursday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // IT201 - Web Development
            [
                'class_id' => 3,
                'subject_id' => $subjects['IT201']->id ?? null,
                'teacher_id' => 1,
                'day_of_week' => 'friday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // IT301 - Operating Systems
            [
                'class_id' => 4,
                'subject_id' => $subjects['IT301']->id ?? null,
                'teacher_id' => 2,
                'day_of_week' => 'monday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // IT401 - Computer Networks
            [
                'class_id' => 5,
                'subject_id' => $subjects['IT401']->id ?? null,
                'teacher_id' => 2,
                'day_of_week' => 'wednesday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // SE401 - Software Engineering
            [
                'class_id' => 6,
                'subject_id' => $subjects['SE401']->id ?? null,
                'teacher_id' => 2,
                'day_of_week' => 'monday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],
            [
                'class_id' => 6,
                'subject_id' => $subjects['SE401']->id ?? null,
                'teacher_id' => 2,
                'day_of_week' => 'friday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // SE501 - Advanced Software Architecture
            [
                'class_id' => 7,
                'subject_id' => $subjects['SE501']->id ?? null,
                'teacher_id' => 2,
                'day_of_week' => 'tuesday',
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'late_tolerance' => 20,
                'status' => 'active',
            ],

            // IT501 - Network Administration
            [
                'class_id' => 8,
                'subject_id' => $subjects['IT501']->id ?? null,
                'teacher_id' => 2,
                'day_of_week' => 'thursday',
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // CE301 - Structural Engineering
            [
                'class_id' => 9,
                'subject_id' => $subjects['CE301']->id ?? null,
                'teacher_id' => 7,
                'day_of_week' => 'tuesday',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],
            [
                'class_id' => 9,
                'subject_id' => $subjects['CE301']->id ?? null,
                'teacher_id' => 7,
                'day_of_week' => 'thursday',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // CE401 - Construction Management
            [
                'class_id' => 10,
                'subject_id' => $subjects['CE401']->id ?? null,
                'teacher_id' => 7,
                'day_of_week' => 'wednesday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // ME201 - Thermodynamics
            [
                'class_id' => 11,
                'subject_id' => $subjects['ME201']->id ?? null,
                'teacher_id' => 3,
                'day_of_week' => 'monday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],
            [
                'class_id' => 11,
                'subject_id' => $subjects['ME201']->id ?? null,
                'teacher_id' => 3,
                'day_of_week' => 'wednesday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // ME301 - Fluid Mechanics
            [
                'class_id' => 12,
                'subject_id' => $subjects['ME301']->id ?? null,
                'teacher_id' => 3,
                'day_of_week' => 'friday',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // EE201 - Circuit Analysis
            [
                'class_id' => 13,
                'subject_id' => $subjects['EE201']->id ?? null,
                'teacher_id' => 3,
                'day_of_week' => 'tuesday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // BUS301 - Business Strategy
            [
                'class_id' => 14,
                'subject_id' => $subjects['BUS301']->id ?? null,
                'teacher_id' => 4,
                'day_of_week' => 'tuesday',
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'late_tolerance' => 20,
                'status' => 'active',
            ],
            [
                'class_id' => 14,
                'subject_id' => $subjects['BUS301']->id ?? null,
                'teacher_id' => 4,
                'day_of_week' => 'thursday',
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'late_tolerance' => 20,
                'status' => 'active',
            ],

            // MBA501 - Marketing Management
            [
                'class_id' => 15,
                'subject_id' => $subjects['MBA501']->id ?? null,
                'teacher_id' => 4,
                'day_of_week' => 'wednesday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // MBA503 - Strategic Management
            [
                'class_id' => 16,
                'subject_id' => $subjects['MBA503']->id ?? null,
                'teacher_id' => 4,
                'day_of_week' => 'monday',
                'start_time' => '15:00:00',
                'end_time' => '17:00:00',
                'late_tolerance' => 20,
                'status' => 'active',
            ],

            // ACC201 - Financial Accounting
            [
                'class_id' => 17,
                'subject_id' => $subjects['ACC201']->id ?? null,
                'teacher_id' => 8,
                'day_of_week' => 'wednesday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],
            [
                'class_id' => 17,
                'subject_id' => $subjects['ACC201']->id ?? null,
                'teacher_id' => 8,
                'day_of_week' => 'friday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // ACC301 - Managerial Accounting
            [
                'class_id' => 18,
                'subject_id' => $subjects['ACC301']->id ?? null,
                'teacher_id' => 8,
                'day_of_week' => 'tuesday',
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // MED101 - Human Anatomy
            [
                'class_id' => 19,
                'subject_id' => $subjects['MED101']->id ?? null,
                'teacher_id' => 5,
                'day_of_week' => 'monday',
                'start_time' => '08:00:00',
                'end_time' => '11:00:00',
                'late_tolerance' => 5,
                'status' => 'active',
            ],
            [
                'class_id' => 19,
                'subject_id' => $subjects['MED101']->id ?? null,
                'teacher_id' => 5,
                'day_of_week' => 'wednesday',
                'start_time' => '08:00:00',
                'end_time' => '11:00:00',
                'late_tolerance' => 5,
                'status' => 'active',
            ],

            // MED201 - Physiology
            [
                'class_id' => 20,
                'subject_id' => $subjects['MED201']->id ?? null,
                'teacher_id' => 5,
                'day_of_week' => 'friday',
                'start_time' => '08:00:00',
                'end_time' => '11:00:00',
                'late_tolerance' => 5,
                'status' => 'active',
            ],

            // NUR101 - Fundamentals of Nursing
            [
                'class_id' => 21,
                'subject_id' => $subjects['NUR101']->id ?? null,
                'teacher_id' => 5,
                'day_of_week' => 'tuesday',
                'start_time' => '13:00:00',
                'end_time' => '16:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // ENG301 - Modern American Literature
            [
                'class_id' => 22,
                'subject_id' => $subjects['ENG301']->id ?? null,
                'teacher_id' => 6,
                'day_of_week' => 'tuesday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],
            [
                'class_id' => 22,
                'subject_id' => $subjects['ENG301']->id ?? null,
                'teacher_id' => 6,
                'day_of_week' => 'thursday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'late_tolerance' => 15,
                'status' => 'active',
            ],

            // ENG401 - Creative Writing
            [
                'class_id' => 23,
                'subject_id' => $subjects['ENG401']->id ?? null,
                'teacher_id' => 6,
                'day_of_week' => 'wednesday',
                'start_time' => '15:00:00',
                'end_time' => '17:00:00',
                'late_tolerance' => 20,
                'status' => 'active',
            ],

            // ART101 - Drawing Fundamentals
            [
                'class_id' => 24,
                'subject_id' => $subjects['ART101']->id ?? null,
                'teacher_id' => 6,
                'day_of_week' => 'monday',
                'start_time' => '14:00:00',
                'end_time' => '17:00:00',
                'late_tolerance' => 10,
                'status' => 'active',
            ],

            // ART401 - Digital Design
            [
                'class_id' => 25,
                'subject_id' => $subjects['ART401']->id ?? null,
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
