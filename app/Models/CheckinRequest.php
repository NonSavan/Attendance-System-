<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckinRequest extends Model
{
    protected $fillable = [
        'checkin_session_id', 'assignment_id', 'student_id', 'status',
        'requested_at', 'decided_by', 'decided_at', 'attendance_id', 'note',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
            'checkin_session_id' => 'integer',
            'assignment_id' => 'integer',
            'student_id' => 'integer',
            'decided_by' => 'integer',
            'attendance_id' => 'integer',
        ];
    }

    public function checkinSession(): BelongsTo
    {
        return $this->belongsTo(CheckinSession::class, 'checkin_session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }
}
