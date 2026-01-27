<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'address',
        'bio',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the teacher profile.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the schedules for the teacher.
     */
    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * Get all classes taught by this teacher (through schedules).
     */
    public function classes()
    {
        return $this->hasManyThrough(
            ClassModel::class,
            Schedule::class,
            'teacher_id',
            'id',
            'id',
            'class_id'
        )->distinct();
    }

    /**
     * Get all students taught by this teacher.
     */
    public function students()
    {
        $classIds = $this->schedules()->pluck('class_id')->unique();
        
        return Student::whereHas('enrollments', function ($query) use ($classIds) {
            $query->whereIn('class_id', $classIds);
        });
    }

    /**
     * Get schedules for a specific day.
     */
    public function schedulesForDay($dayOfWeek)
    {
        return $this->schedules()
            ->where('day_of_week', $dayOfWeek)
            ->where('status', 'active')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Get today's schedules.
     */
    public function todaySchedules()
    {
        $today = strtolower(now()->format('l'));
        return $this->schedulesForDay($today);
    }

    /**
     * Get subjects taught by this teacher.
     */
    public function subjects()
    {
        return Subject::whereHas('schedules', function ($query) {
            $query->where('teacher_id', $this->id);
        })->distinct()->get();
    }
}