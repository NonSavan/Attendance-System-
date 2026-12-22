<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    public const STATUSES = ['Present', 'Absent', 'Late', 'Excused'];

    /** @var array<string, string> UI labels mapped to stored single-letter codes. */
    public const STATUS_CODES = [
        'Present' => 'P',
        'Absent' => 'A',
        'Late' => 'L',
        'Excused' => 'E',
    ];

    /** @var array<string, string> Stored single-letter codes mapped to UI labels. */
    public const STATUS_LABELS = [
        'P' => 'Present',
        'A' => 'Absent',
        'L' => 'Late',
        'E' => 'Excused',
    ];

    protected $fillable = [
        'major_id', 'academic_year_id', 'semester_id', 'class_id',
        'subject_id', 'lecturer_id', 'assignment_id', 'makeup_class_id', 'student_id',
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
            'makeup_class_id' => 'integer',
            'student_id' => 'integer',
            'recorded_by' => 'integer',
        ];
    }

    /**
     * Expose status labels to the app while persisting single-letter codes (P/A/L/E).
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => self::statusLabel($value),
            set: fn (?string $value): ?string => self::statusCode($value),
        );
    }

    public static function statusLabel(?string $status): ?string
    {
        if ($status === null || $status === '') {
            return $status;
        }

        return self::STATUS_LABELS[$status] ?? $status;
    }

    public static function statusCode(?string $status): ?string
    {
        if ($status === null || $status === '') {
            return $status;
        }

        return self::STATUS_CODES[$status] ?? $status;
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(SubjectAssignment::class, 'assignment_id');
    }

    public function makeupClass(): BelongsTo
    {
        return $this->belongsTo(MakeUpClass::class, 'makeup_class_id');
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
