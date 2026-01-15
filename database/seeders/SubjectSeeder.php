<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subjects = [
            // Computer Science Program (program_id: 1) - Bachelor of Computer Science
            ['program_id' => 1, 'code' => 'CS101', 'name' => 'Introduction to Programming', 'description' => 'Basic programming concepts and logic.'],
            ['program_id' => 1, 'code' => 'CS201', 'name' => 'Data Structures', 'description' => 'Arrays, linked lists, trees, and graphs.'],
            ['program_id' => 1, 'code' => 'CS301', 'name' => 'Database Management', 'description' => 'SQL, database design, and normalization.'],
            ['program_id' => 1, 'code' => 'CS401', 'name' => 'Algorithms', 'description' => 'Algorithm design and analysis.'],

            // Software Engineering Program (program_id: 2) - Master of Software Engineering
            ['program_id' => 2, 'code' => 'SE401', 'name' => 'Software Engineering', 'description' => 'Software development lifecycle and methodologies.'],
            ['program_id' => 2, 'code' => 'SE501', 'name' => 'Advanced Software Architecture', 'description' => 'Design patterns and architectural styles.'],
            ['program_id' => 2, 'code' => 'SE502', 'name' => 'Software Testing', 'description' => 'Testing strategies and quality assurance.'],

            // Information Technology Program (program_id: 3) - Bachelor of Information Technology
            ['program_id' => 3, 'code' => 'IT201', 'name' => 'Web Development', 'description' => 'HTML, CSS, JavaScript, and web frameworks.'],
            ['program_id' => 3, 'code' => 'IT301', 'name' => 'Operating Systems', 'description' => 'OS concepts, processes, and memory management.'],
            ['program_id' => 3, 'code' => 'IT401', 'name' => 'Computer Networks', 'description' => 'Network protocols and architecture.'],
            ['program_id' => 3, 'code' => 'IT501', 'name' => 'Network Administration', 'description' => 'Network setup and maintenance.'],

            // Civil Engineering Program (program_id: 4) - Bachelor of Civil Engineering
            ['program_id' => 4, 'code' => 'CE101', 'name' => 'Engineering Mechanics', 'description' => 'Statics and dynamics fundamentals.'],
            ['program_id' => 4, 'code' => 'CE201', 'name' => 'Surveying', 'description' => 'Land measurement and mapping.'],
            ['program_id' => 4, 'code' => 'CE301', 'name' => 'Structural Engineering', 'description' => 'Design of structures and load analysis.'],
            ['program_id' => 4, 'code' => 'CE401', 'name' => 'Construction Management', 'description' => 'Project planning and execution.'],

            // Mechanical Engineering Program (program_id: 5) - Bachelor of Mechanical Engineering
            ['program_id' => 5, 'code' => 'ME101', 'name' => 'Engineering Drawing', 'description' => 'Technical drawing and CAD basics.'],
            ['program_id' => 5, 'code' => 'ME201', 'name' => 'Thermodynamics', 'description' => 'Heat and energy systems.'],
            ['program_id' => 5, 'code' => 'ME301', 'name' => 'Fluid Mechanics', 'description' => 'Fluid behavior and dynamics.'],
            ['program_id' => 5, 'code' => 'ME401', 'name' => 'Machine Design', 'description' => 'Mechanical component design.'],

            // Electrical Engineering Program (program_id: 6) - Bachelor of Electrical Engineering
            ['program_id' => 6, 'code' => 'EE101', 'name' => 'Basic Electronics', 'description' => 'Electronic components and circuits.'],
            ['program_id' => 6, 'code' => 'EE201', 'name' => 'Circuit Analysis', 'description' => 'AC/DC circuit theory.'],
            ['program_id' => 6, 'code' => 'EE301', 'name' => 'Digital Electronics', 'description' => 'Logic gates and digital systems.'],
            ['program_id' => 6, 'code' => 'EE401', 'name' => 'Power Systems', 'description' => 'Electrical power generation and distribution.'],

            // Business Administration Program (program_id: 7) - Bachelor of Business Administration
            ['program_id' => 7, 'code' => 'BUS101', 'name' => 'Introduction to Business', 'description' => 'Business fundamentals and concepts.'],
            ['program_id' => 7, 'code' => 'BUS201', 'name' => 'Financial Management', 'description' => 'Corporate finance and investment.'],
            ['program_id' => 7, 'code' => 'BUS301', 'name' => 'Business Strategy', 'description' => 'Strategic planning and analysis.'],
            ['program_id' => 7, 'code' => 'BUS401', 'name' => 'Entrepreneurship', 'description' => 'Starting and managing new ventures.'],

            // MBA Program (program_id: 8) - Master of Business Administration
            ['program_id' => 8, 'code' => 'MBA501', 'name' => 'Marketing Management', 'description' => 'Marketing strategies and consumer behavior.'],
            ['program_id' => 8, 'code' => 'MBA502', 'name' => 'Operations Management', 'description' => 'Production and supply chain management.'],
            ['program_id' => 8, 'code' => 'MBA503', 'name' => 'Strategic Management', 'description' => 'Advanced business strategy.'],
            ['program_id' => 8, 'code' => 'MBA504', 'name' => 'Leadership', 'description' => 'Leadership theories and practice.'],

            // Accounting Program (program_id: 9) - Bachelor of Accounting
            ['program_id' => 9, 'code' => 'ACC101', 'name' => 'Principles of Accounting', 'description' => 'Basic accounting concepts.'],
            ['program_id' => 9, 'code' => 'ACC201', 'name' => 'Financial Accounting', 'description' => 'Financial statement preparation.'],
            ['program_id' => 9, 'code' => 'ACC301', 'name' => 'Managerial Accounting', 'description' => 'Cost accounting and budgeting.'],
            ['program_id' => 9, 'code' => 'ACC401', 'name' => 'Auditing', 'description' => 'Audit procedures and standards.'],

            // Medicine Program (program_id: 10) - Doctor of Medicine
            ['program_id' => 10, 'code' => 'MED101', 'name' => 'Human Anatomy', 'description' => 'Structure of the human body.'],
            ['program_id' => 10, 'code' => 'MED201', 'name' => 'Physiology', 'description' => 'Function of body systems.'],
            ['program_id' => 10, 'code' => 'MED301', 'name' => 'Pathology', 'description' => 'Disease mechanisms and diagnosis.'],
            ['program_id' => 10, 'code' => 'MED401', 'name' => 'Clinical Medicine', 'description' => 'Patient care and treatment.'],

            // Nursing Program (program_id: 11) - Bachelor of Nursing
            ['program_id' => 11, 'code' => 'NUR101', 'name' => 'Fundamentals of Nursing', 'description' => 'Basic nursing skills and care.'],
            ['program_id' => 11, 'code' => 'NUR201', 'name' => 'Medical-Surgical Nursing', 'description' => 'Care for adult patients.'],
            ['program_id' => 11, 'code' => 'NUR301', 'name' => 'Pediatric Nursing', 'description' => 'Care for children and infants.'],
            ['program_id' => 11, 'code' => 'NUR401', 'name' => 'Community Health Nursing', 'description' => 'Public health and prevention.'],

            // English Program (program_id: 12) - Bachelor of Arts in English
            ['program_id' => 12, 'code' => 'ENG101', 'name' => 'English Composition', 'description' => 'Writing and rhetoric.'],
            ['program_id' => 12, 'code' => 'ENG201', 'name' => 'British Literature', 'description' => 'Survey of British literary works.'],
            ['program_id' => 12, 'code' => 'ENG301', 'name' => 'Modern American Literature', 'description' => 'Contemporary American authors.'],
            ['program_id' => 12, 'code' => 'ENG401', 'name' => 'Creative Writing', 'description' => 'Fiction and poetry writing.'],

            // Fine Arts Program (program_id: 13) - Bachelor of Fine Arts
            ['program_id' => 13, 'code' => 'ART101', 'name' => 'Drawing Fundamentals', 'description' => 'Basic drawing techniques.'],
            ['program_id' => 13, 'code' => 'ART201', 'name' => 'Painting', 'description' => 'Oil and acrylic painting methods.'],
            ['program_id' => 13, 'code' => 'ART301', 'name' => 'Sculpture', 'description' => '3D art and modeling.'],
            ['program_id' => 13, 'code' => 'ART401', 'name' => 'Digital Design', 'description' => 'Graphic design and digital media.'],
        ];

        foreach ($subjects as $subject) {
            Subject::create($subject);
        }
    }
}