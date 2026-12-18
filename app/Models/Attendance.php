<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    public const STATUSES = ['Present', 'Absent', 'Late', 'Excused'];

    protected $fillable = [
        'major_id', 'academic_year_id', 'semester_id', 'class_id',
        'subject_id', 'lecturer_id', 'assignment_id', 'student_id',
        'attendance_date', 'session', 'status', 'notes', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date:Y-m-d',
            'major_id' => 'integer',
            'academic_year_id' => 'integer',
            'semester_id' => 'integer',
            'class_id' => 'integer',
            'subject_id' => 'integer',
            'lecturer_id' => 'integer',
            'assignment_id' => 'integer',
            'student_id' => 'integer',
            'recorded_by' => 'integer',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(SubjectAssignment::class, 'assignment_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class);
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

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AttendanceAuditLog::class);
    }

    public function checkinRequests(): HasMany
    {
        return $this->hasMany(CheckinRequest::class);
    }
}
