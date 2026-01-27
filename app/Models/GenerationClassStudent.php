<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GenerationClassStudent extends Model
{
  use HasFactory;

  protected $table = 'generation_class_student';

  protected $fillable = [
    'generation_id',
    'class_id',
    'student_id',
  ];

  protected $casts = [
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
  ];

  /**
   * Get the generation for this enrollment.
   */
  public function generation()
  {
    return $this->belongsTo(Generation::class);
  }

  /**
   * Get the class for this enrollment.
   */
  public function class()
  {
    return $this->belongsTo(ClassModel::class, 'class_id');
  }

  /**
   * Get the student for this enrollment.
   */
  public function student()
  {
    return $this->belongsTo(Student::class);
  }
}
