<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CheckinSession extends Model
{
    protected $fillable = [
        'assignment_id', 'major_id', 'academic_year_id', 'semester_id',
        'class_id', 'subject_id', 'lecturer_id', 'attendance_date', 'session',
        'token', 'code', 'status', 'expires_at', 'created_by', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date:Y-m-d',
            'expires_at' => 'datetime',
            'closed_at' => 'datetime',
            'created_by' => 'integer',
            'assignment_id' => 'integer',
            'major_id' => 'integer',
            'academic_year_id' => 'integer',
            'semester_id' => 'integer',
            'class_id' => 'integer',
            'subject_id' => 'integer',
            'lecturer_id' => 'integer',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(SubjectAssignment::class, 'assignment_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(CheckinRequest::class, 'checkin_session_id');
    }
}
