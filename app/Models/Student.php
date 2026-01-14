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
        'generation_id',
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
     * Get the generation that the student belongs to.
     */
    public function generation()
    {
        return $this->belongsTo(Generation::class);
    }

    /**
     * Get the program through generation.
     * Helper accessor for easier access.
     */
    public function getProgramAttribute()
    {
        return $this->generation?->program;
    }

    /**
     * Get the classes that the student is enrolled in.
     */
    public function classes()
    {
        return $this->belongsToMany(ClassModel::class, 'class_student', 'student_id', 'class_id')
            ->withTimestamps();
    }

    /**
     * Get the attendances for the student.
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
}
