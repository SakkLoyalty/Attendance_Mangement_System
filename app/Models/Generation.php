<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Generation extends Model
{
  use HasFactory;

  protected $fillable = [
    'program_id',
    'year',
    'generation_number',
    'name',
    'status',
  ];

  /**
   * Get the program this generation belongs to.
   */
  public function program()
  {
    return $this->belongsTo(Program::class);
  }

  /**
   * Get all students in this generation.
   */
  public function students()
  {
    return $this->hasMany(Student::class);
  }

  /**
   * Get formatted display name.
   * Example: "Gen 5 (2026)" or "Generation 5 - 2026"
   */
  public function getDisplayNameAttribute()
  {
    return "Gen {$this->generation_number} ({$this->year})";
  }

  /**
   * Get full display name with program.
   * Example: "Software Development - Gen 5 (2026)"
   */
  public function getFullDisplayNameAttribute()
  {
    return "{$this->program->name} - Gen {$this->generation_number} ({$this->year})";
  }
}
