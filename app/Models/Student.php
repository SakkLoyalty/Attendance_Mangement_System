<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'student_id',
        'phone',
        'address',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the student profile.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all generation-class enrollments for this student.
     * Returns pivot records with generation_id, class_id, student_id
     */
    public function enrollments()
    {
        return $this->hasMany(GenerationClassStudent::class);
    }

    /**
     * Get the generations that the student belongs to (through enrollments).
     */
    public function generations()
    {
        return $this->belongsToMany(Generation::class, 'generation_class_student')
            ->withPivot('class_id')
            ->withTimestamps();
    }

    /**
     * Get the classes that the student is enrolled in (through enrollments).
     */
    public function classes()
    {
        return $this->belongsToMany(ClassModel::class, 'generation_class_student')
            ->withPivot('generation_id')
            ->withTimestamps();
    }

    /**
     * Get classes for a specific generation.
     */
    public function classesInGeneration($generationId)
    {
        return $this->belongsToMany(ClassModel::class, 'generation_class_student')
            ->wherePivot('generation_id', $generationId)
            ->withTimestamps();
    }

    /**
     * Get the primary/current generation (most recent enrollment).
     * Helper for displaying main generation info.
     */
    public function getCurrentGenerationAttribute()
    {
        return $this->generations()
            ->orderBy('generation_class_student.created_at', 'desc')
            ->first();
    }

    /**
     * Get the attendances for the student.
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Check if student is enrolled in a specific class.
     */
    public function isEnrolledIn($classId, $generationId = null)
    {
        $query = $this->enrollments()->where('class_id', $classId);

        if ($generationId) {
            $query->where('generation_id', $generationId);
        }

        return $query->exists();
    }

    /**
     * Enroll student in a class for a generation.
     */
    public function enrollIn($generationId, $classId)
    {
        // Check if already enrolled
        if ($this->isEnrolledIn($classId, $generationId)) {
            return false;
        }

        GenerationClassStudent::create([
            'generation_id' => $generationId,
            'class_id' => $classId,
            'student_id' => $this->id,
        ]);

        return true;
    }

    /**
     * Unenroll student from a class.
     */
    public function unenrollFrom($classId, $generationId = null)
    {
        $query = $this->enrollments()->where('class_id', $classId);

        if ($generationId) {
            $query->where('generation_id', $generationId);
        }

        return $query->delete();
    }
}
