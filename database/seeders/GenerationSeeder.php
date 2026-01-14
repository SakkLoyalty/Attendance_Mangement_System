<?php

namespace Database\Seeders;

use App\Models\Generation;
use Illuminate\Database\Seeder;

class GenerationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $generations = [
            // Computer Science - Bachelor (Program ID: 1)
            [
                'program_id' => 1,
                'year' => 2023,
                'generation_number' => 1,
                'name' => 'Batch 2023',
                'status' => 'graduated',
            ],
            [
                'program_id' => 1,
                'year' => 2024,
                'generation_number' => 2,
                'name' => 'Batch 2024',
                'status' => 'active',
            ],
            [
                'program_id' => 1,
                'year' => 2025,
                'generation_number' => 3,
                'name' => 'Batch 2025',
                'status' => 'active',
            ],
            [
                'program_id' => 1,
                'year' => 2026,
                'generation_number' => 4,
                'name' => 'Batch 2026',
                'status' => 'active',
            ],

            // Software Engineering - Master (Program ID: 2)
            [
                'program_id' => 2,
                'year' => 2024,
                'generation_number' => 1,
                'name' => 'Cohort 2024',
                'status' => 'active',
            ],
            [
                'program_id' => 2,
                'year' => 2025,
                'generation_number' => 2,
                'name' => 'Cohort 2025',
                'status' => 'active',
            ],
            [
                'program_id' => 2,
                'year' => 2026,
                'generation_number' => 3,
                'name' => 'Cohort 2026',
                'status' => 'active',
            ],

            // Information Technology - Bachelor (Program ID: 3)
            [
                'program_id' => 3,
                'year' => 2024,
                'generation_number' => 1,
                'name' => 'IT Gen 1',
                'status' => 'active',
            ],
            [
                'program_id' => 3,
                'year' => 2025,
                'generation_number' => 2,
                'name' => 'IT Gen 2',
                'status' => 'active',
            ],
            [
                'program_id' => 3,
                'year' => 2026,
                'generation_number' => 3,
                'name' => 'IT Gen 3',
                'status' => 'active',
            ],

            // Civil Engineering - Bachelor (Program ID: 4)
            [
                'program_id' => 4,
                'year' => 2023,
                'generation_number' => 1,
                'name' => 'CE 2023',
                'status' => 'graduated',
            ],
            [
                'program_id' => 4,
                'year' => 2024,
                'generation_number' => 2,
                'name' => 'CE 2024',
                'status' => 'active',
            ],
            [
                'program_id' => 4,
                'year' => 2025,
                'generation_number' => 3,
                'name' => 'CE 2025',
                'status' => 'active',
            ],

            // Mechanical Engineering - Bachelor (Program ID: 5)
            [
                'program_id' => 5,
                'year' => 2024,
                'generation_number' => 1,
                'name' => 'ME Batch 1',
                'status' => 'active',
            ],
            [
                'program_id' => 5,
                'year' => 2025,
                'generation_number' => 2,
                'name' => 'ME Batch 2',
                'status' => 'active',
            ],
            [
                'program_id' => 5,
                'year' => 2026,
                'generation_number' => 3,
                'name' => 'ME Batch 3',
                'status' => 'active',
            ],

            // Electrical Engineering - Bachelor (Program ID: 6)
            [
                'program_id' => 6,
                'year' => 2025,
                'generation_number' => 1,
                'name' => 'EE 2025',
                'status' => 'active',
            ],
            [
                'program_id' => 6,
                'year' => 2026,
                'generation_number' => 2,
                'name' => 'EE 2026',
                'status' => 'active',
            ],

            // Business Administration - Bachelor (Program ID: 7)
            [
                'program_id' => 7,
                'year' => 2023,
                'generation_number' => 1,
                'name' => 'BBA 2023',
                'status' => 'graduated',
            ],
            [
                'program_id' => 7,
                'year' => 2024,
                'generation_number' => 2,
                'name' => 'BBA 2024',
                'status' => 'active',
            ],
            [
                'program_id' => 7,
                'year' => 2025,
                'generation_number' => 3,
                'name' => 'BBA 2025',
                'status' => 'active',
            ],
            [
                'program_id' => 7,
                'year' => 2026,
                'generation_number' => 4,
                'name' => 'BBA 2026',
                'status' => 'active',
            ],

            // MBA (Program ID: 8)
            [
                'program_id' => 8,
                'year' => 2024,
                'generation_number' => 1,
                'name' => 'MBA 2024',
                'status' => 'active',
            ],
            [
                'program_id' => 8,
                'year' => 2025,
                'generation_number' => 2,
                'name' => 'MBA 2025',
                'status' => 'active',
            ],

            // Accounting - Bachelor (Program ID: 9)
            [
                'program_id' => 9,
                'year' => 2024,
                'generation_number' => 1,
                'name' => 'Accounting 2024',
                'status' => 'active',
            ],
            [
                'program_id' => 9,
                'year' => 2025,
                'generation_number' => 2,
                'name' => 'Accounting 2025',
                'status' => 'active',
            ],
            [
                'program_id' => 9,
                'year' => 2026,
                'generation_number' => 3,
                'name' => 'Accounting 2026',
                'status' => 'active',
            ],

            // Medicine - MD (Program ID: 10)
            [
                'program_id' => 10,
                'year' => 2022,
                'generation_number' => 1,
                'name' => 'MD Class of 2022',
                'status' => 'graduated',
            ],
            [
                'program_id' => 10,
                'year' => 2023,
                'generation_number' => 2,
                'name' => 'MD Class of 2023',
                'status' => 'active',
            ],
            [
                'program_id' => 10,
                'year' => 2024,
                'generation_number' => 3,
                'name' => 'MD Class of 2024',
                'status' => 'active',
            ],

            // Nursing - Bachelor (Program ID: 11)
            [
                'program_id' => 11,
                'year' => 2024,
                'generation_number' => 1,
                'name' => 'Nursing 2024',
                'status' => 'active',
            ],
            [
                'program_id' => 11,
                'year' => 2025,
                'generation_number' => 2,
                'name' => 'Nursing 2025',
                'status' => 'active',
            ],

            // English - Bachelor of Arts (Program ID: 12)
            [
                'program_id' => 12,
                'year' => 2024,
                'generation_number' => 1,
                'name' => 'English 2024',
                'status' => 'active',
            ],
            [
                'program_id' => 12,
                'year' => 2025,
                'generation_number' => 2,
                'name' => 'English 2025',
                'status' => 'active',
            ],
            [
                'program_id' => 12,
                'year' => 2026,
                'generation_number' => 3,
                'name' => 'English 2026',
                'status' => 'active',
            ],

            // Fine Arts - Bachelor (Program ID: 13)
            [
                'program_id' => 13,
                'year' => 2025,
                'generation_number' => 1,
                'name' => 'BFA 2025',
                'status' => 'active',
            ],
            [
                'program_id' => 13,
                'year' => 2026,
                'generation_number' => 2,
                'name' => 'BFA 2026',
                'status' => 'active',
            ],
        ];

        foreach ($generations as $generation) {
            Generation::create($generation);
        }
    }
}