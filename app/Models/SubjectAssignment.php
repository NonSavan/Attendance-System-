<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubjectAssignment extends Model
{
    protected $fillable = [
        'major_id', 'academic_year_id', 'semester_id', 'class_id',
        'subject_id', 'lecturer_id', 'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'major_id' => 'integer',
            'academic_year_id' => 'integer',
            'semester_id' => 'integer',
            'class_id' => 'integer',
            'subject_id' => 'integer',
            'lecturer_id' => 'integer',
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

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'assignment_id');
    }

    public function checkinSessions(): HasMany
    {
        return $this->hasMany(CheckinSession::class, 'assignment_id');
    }
}
