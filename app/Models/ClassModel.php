<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class ClassModel extends Model
{
    use HasFactory;

    protected $table = 'classes';

    protected $fillable = [
        'generation_id',
        'year_level',
        'name',
        'code',
        'room',
        'latitude',
        'longitude',
        'radius',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'year_level' => 'integer',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'radius' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    /**
     * Get the generation that owns the class.
     */
    public function generation(): BelongsTo
    {
        return $this->belongsTo(Generation::class);
    }

    /**
     * Get the program through generation.
     * Accessor for easier access.
     */
    public function getProgramAttribute()
    {
        return $this->generation?->program;
    }

    /**
     * Check if class is currently active (within date range).
     */
    public function isActive(): bool
    {
        $today = now()->toDateString();
        return $this->status === 'active'
            && $this->start_date <= $today
            && $this->end_date >= $today;
    }

    /**
     * Check if class is upcoming (not started yet).
     */
    public function isUpcoming(): bool
    {
        return $this->status === 'upcoming'
            && $this->start_date > now()->toDateString();
    }

    /**
     * Check if class is completed (ended).
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed'
            || $this->end_date < now()->toDateString();
    }

    /**
     * Get class duration in days.
     */
    public function getDurationAttribute(): int
    {
        return $this->start_date->diffInDays($this->end_date) + 1;
    }

    /**
     * Get class progress percentage.
     */
    public function getProgressAttribute(): float
    {
        if ($this->isUpcoming()) {
            return 0;
        }

        if ($this->isCompleted()) {
            return 100;
        }

        $totalDays = $this->start_date->diffInDays($this->end_date) + 1;
        $elapsedDays = $this->start_date->diffInDays(now()) + 1;

        return round(($elapsedDays / $totalDays) * 100, 2);
    }

    /**
     * Get the schedules for the class.
     */
    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'class_id');
    }

    /**
     * Get the students enrolled in the class.
     */
    public function students()
    {
        return $this->belongsToMany(Student::class, 'class_student', 'class_id', 'student_id')
            ->withTimestamps();
    }
}
