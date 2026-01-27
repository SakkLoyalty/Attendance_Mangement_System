<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Program extends Model
{
    use HasFactory;

    protected $fillable = [
        'major_id',
        'name',
        'description',
    ];

    /**
     * Get the major that owns the program.
     */
    public function major()
    {
        return $this->belongsTo(Major::class);
    }

    /**
     * Get the classes for the program.
     */
    public function classes()
    {
        return $this->hasMany(ClassModel::class);
    }

    /**
     * Get the students enrolled in the program (through generations).
     */
    public function students()
    {
        return $this->hasManyThrough(
            Student::class,
            Generation::class,
            'program_id',    // Foreign key on generations table
            'id',            // Foreign key on students table
            'id',            // Local key on programs table
            'id'             // Local key on generations table
        )->join('generation_class_student', 'students.id', '=', 'generation_class_student.student_id')
            ->where('generation_class_student.generation_id', '=', DB::raw('generations.id'))
            ->select('students.*')
            ->distinct();
    }

    /**
     * Get the subjects for the program.
     */
    public function subjects()
    {
        return $this->hasMany(Subject::class);
    }

    /**
     * Get the generations for the program.
     */
    public function generations()
    {
        return $this->hasMany(Generation::class);
    }
}
