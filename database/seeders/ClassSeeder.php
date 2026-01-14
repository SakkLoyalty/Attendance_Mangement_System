<?php

namespace Database\Seeders;

use App\Models\ClassModel;
use Illuminate\Database\Seeder;

class ClassSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $classes = [
            // Computer Science Bachelor - Batch 2026 (Generation ID: 4)
            [
                'generation_id' => 4,
                'name' => 'Data Structures and Algorithms',
                'code' => 'CS201-2026',
                'room' => 'Building A, Room 301',
                'latitude' => 11.58800629,
                'longitude' => 104.93023729,
                'radius' => 50,
            ],
            [
                'generation_id' => 4,
                'name' => 'Database Management Systems',
                'code' => 'CS301-2026',
                'room' => 'Building A, Room 302',
                'latitude' => 11.58805629,
                'longitude' => 104.93028729,
                'radius' => 50,
            ],
            [
                'generation_id' => 4,
                'name' => 'Web Development',
                'code' => 'CS202-2026',
                'room' => 'Building A, Room 303',
                'latitude' => 11.58810629,
                'longitude' => 104.93033729,
                'radius' => 50,
            ],

            // Computer Science Bachelor - Batch 2025 (Generation ID: 3)
            [
                'generation_id' => 3,
                'name' => 'Operating Systems',
                'code' => 'CS302-2025',
                'room' => 'Building A, Room 304',
                'latitude' => 11.58815629,
                'longitude' => 104.93038729,
                'radius' => 50,
            ],
            [
                'generation_id' => 3,
                'name' => 'Computer Networks',
                'code' => 'CS303-2025',
                'room' => 'Building A, Room 305',
                'latitude' => 11.58820629,
                'longitude' => 104.93043729,
                'radius' => 50,
            ],

            // Software Engineering Master - Cohort 2026 (Generation ID: 7)
            [
                'generation_id' => 7,
                'name' => 'Software Engineering Principles',
                'code' => 'SE401-2026',
                'room' => 'Building B, Room 201',
                'latitude' => 11.58810629,
                'longitude' => 104.93033729,
                'radius' => 75,
            ],
            [
                'generation_id' => 7,
                'name' => 'Advanced Software Architecture',
                'code' => 'SE402-2026',
                'room' => 'Building B, Room 202',
                'latitude' => 11.58812629,
                'longitude' => 104.93035729,
                'radius' => 75,
            ],

            // Information Technology - IT Gen 3 (Generation ID: 10)
            [
                'generation_id' => 10,
                'name' => 'Network Administration',
                'code' => 'IT301-2026',
                'room' => 'Building B, Room 203',
                'latitude' => 11.58814629,
                'longitude' => 104.93037729,
                'radius' => 50,
            ],

            // Civil Engineering - CE 2025 (Generation ID: 13)
            [
                'generation_id' => 13,
                'name' => 'Structural Engineering',
                'code' => 'CE301-2025',
                'room' => 'Engineering Building, Room 101',
                'latitude' => 11.58795629,
                'longitude' => 104.93018729,
                'radius' => 50,
            ],
            [
                'generation_id' => 13,
                'name' => 'Construction Management',
                'code' => 'CE302-2025',
                'room' => 'Engineering Building, Room 102',
                'latitude' => 11.58797629,
                'longitude' => 104.93020729,
                'radius' => 50,
            ],

            // Mechanical Engineering - ME Batch 3 (Generation ID: 16)
            [
                'generation_id' => 16,
                'name' => 'Thermodynamics',
                'code' => 'ME201-2026',
                'room' => 'Engineering Building, Room 205',
                'latitude' => 11.58790629,
                'longitude' => 104.93013729,
                'radius' => 50,
            ],
            [
                'generation_id' => 16,
                'name' => 'Fluid Mechanics',
                'code' => 'ME202-2026',
                'room' => 'Engineering Building, Room 206',
                'latitude' => 11.58792629,
                'longitude' => 104.93015729,
                'radius' => 50,
            ],

            // Electrical Engineering - EE 2026 (Generation ID: 18)
            [
                'generation_id' => 18,
                'name' => 'Circuit Analysis',
                'code' => 'EE201-2026',
                'room' => 'Engineering Building, Room 301',
                'latitude' => 11.58785629,
                'longitude' => 104.93008729,
                'radius' => 50,
            ],

            // Business Administration - BBA 2026 (Generation ID: 22)
            [
                'generation_id' => 22,
                'name' => 'Business Strategy',
                'code' => 'BUS301-2026',
                'room' => 'Business School, Room 401',
                'latitude' => 11.58815629,
                'longitude' => 104.93038729,
                'radius' => 60,
            ],
            [
                'generation_id' => 22,
                'name' => 'Marketing Management',
                'code' => 'BUS302-2026',
                'room' => 'Business School, Room 402',
                'latitude' => 11.58817629,
                'longitude' => 104.93040729,
                'radius' => 60,
            ],

            // MBA - MBA 2025 (Generation ID: 24)
            [
                'generation_id' => 24,
                'name' => 'Strategic Management',
                'code' => 'MBA501-2025',
                'room' => 'Business School, Room 501',
                'latitude' => 11.58822629,
                'longitude' => 104.93045729,
                'radius' => 60,
            ],

            // Accounting - Accounting 2026 (Generation ID: 27)
            [
                'generation_id' => 27,
                'name' => 'Financial Accounting',
                'code' => 'ACC201-2026',
                'room' => 'Business School, Room 301',
                'latitude' => 11.58820629,
                'longitude' => 104.93043729,
                'radius' => 60,
            ],
            [
                'generation_id' => 27,
                'name' => 'Managerial Accounting',
                'code' => 'ACC202-2026',
                'room' => 'Business School, Room 302',
                'latitude' => 11.58822629,
                'longitude' => 104.93045729,
                'radius' => 60,
            ],

            // Medicine - MD Class of 2024 (Generation ID: 30)
            [
                'generation_id' => 30,
                'name' => 'Human Anatomy',
                'code' => 'MED101-2024',
                'room' => 'Medical Building, Lab 1',
                'latitude' => 11.58785629,
                'longitude' => 104.93008729,
                'radius' => 100,
            ],
            [
                'generation_id' => 30,
                'name' => 'Physiology',
                'code' => 'MED102-2024',
                'room' => 'Medical Building, Lab 2',
                'latitude' => 11.58787629,
                'longitude' => 104.93010729,
                'radius' => 100,
            ],

            // Nursing - Nursing 2025 (Generation ID: 32)
            [
                'generation_id' => 32,
                'name' => 'Fundamentals of Nursing',
                'code' => 'NUR201-2025',
                'room' => 'Medical Building, Room 201',
                'latitude' => 11.58783629,
                'longitude' => 104.93006729,
                'radius' => 75,
            ],

            // English - English 2026 (Generation ID: 35)
            [
                'generation_id' => 35,
                'name' => 'Modern American Literature',
                'code' => 'ENG301-2026',
                'room' => 'Humanities Building, Room 201',
                'latitude' => 11.58825629,
                'longitude' => 104.93048729,
                'radius' => 50,
            ],
            [
                'generation_id' => 35,
                'name' => 'Creative Writing',
                'code' => 'ENG302-2026',
                'room' => 'Humanities Building, Room 202',
                'latitude' => 11.58827629,
                'longitude' => 104.93050729,
                'radius' => 50,
            ],

            // Fine Arts - BFA 2026 (Generation ID: 37)
            [
                'generation_id' => 37,
                'name' => 'Drawing Fundamentals',
                'code' => 'ART201-2026',
                'room' => 'Arts Building, Studio 1',
                'latitude' => 11.58830629,
                'longitude' => 104.93053729,
                'radius' => 50,
            ],
            [
                'generation_id' => 37,
                'name' => 'Digital Design',
                'code' => 'ART202-2026',
                'room' => 'Arts Building, Studio 2',
                'latitude' => 11.58832629,
                'longitude' => 104.93055729,
                'radius' => 50,
            ],
        ];

        foreach ($classes as $class) {
            ClassModel::create($class);
        }
    }
}
