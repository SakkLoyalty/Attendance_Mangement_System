<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'program_id',
        'name',
        'code',
        'description',
    ];

    /**
     * Get the program that owns the subject.
     */
    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * Get the schedules for this subject.
     */
    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * Get full subject name with code.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->code} - {$this->name}";
    }
}
