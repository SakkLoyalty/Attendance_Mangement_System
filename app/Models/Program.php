<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
     * Get the students enrolled in the program.
     */
    public function students()
    {
        return $this->hasMany(Student::class);
    }
}