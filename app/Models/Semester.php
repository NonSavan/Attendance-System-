<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    protected $fillable = ['academic_year_id', 'major_id', 'name', 'start_date', 'end_date', 'active'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'academic_year_id' => 'integer',
            'major_id' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(SubjectAssignment::class);
    }
}
