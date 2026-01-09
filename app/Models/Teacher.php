<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'bio',
    ];

    /**
     * Get the schedules for the teacher.
     */
    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }
}