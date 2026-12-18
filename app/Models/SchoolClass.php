<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    protected $table = 'classes';

    protected $fillable = ['major_id', 'academic_year_id', 'name', 'description', 'active'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'major_id' => 'integer',
            'academic_year_id' => 'integer',
        ];
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'class_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(SubjectAssignment::class, 'class_id');
    }
}
