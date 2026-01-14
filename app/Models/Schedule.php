<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'class_id',
        'teacher_id',
        'day_of_week',
        'start_time',
        'end_time',
        'late_tolerance',
        'status',
    ];

    protected $casts = [
        'late_tolerance' => 'integer',
    ];

    /**
     * Get the class that owns the schedule.
     */
    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    /**
     * Get the teacher assigned to the schedule.
     */
    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    /**
     * Get the attendances for the schedule.
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Check if a given time is within the late tolerance.
     */
    public function isWithinLateTolerance(string $checkTime): bool
    {
        $startTime = Carbon::parse($this->start_time);
        $checkTimeCarbon = Carbon::parse($checkTime);
        $lateMinutes = $checkTimeCarbon->diffInMinutes($startTime, false);
        
        return $lateMinutes >= 0 && $lateMinutes <= $this->late_tolerance;
    }

    /**
     * Check if currently in session.
     */
    public function isCurrentlyInSession(): bool
    {
        $now = Carbon::now();
        $currentDay = strtolower($now->englishDayOfWeek);
        
        if ($this->day_of_week !== $currentDay) {
            return false;
        }

        $currentTime = $now->format('H:i');
        $startTime = Carbon::parse($this->start_time)->format('H:i');
        $endTime = Carbon::parse($this->end_time)->format('H:i');

        return $currentTime >= $startTime && $currentTime <= $endTime;
    }

    /**
     * Get the maximum allowed check-in time.
     */
    public function getMaxCheckInTime(): string
    {
        return Carbon::parse($this->start_time)
            ->addMinutes($this->late_tolerance)
            ->format('H:i');
    }

    /**
     * Scope to get active schedules.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope to get inactive schedules.
     */
    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }
}