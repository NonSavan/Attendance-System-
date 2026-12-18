<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'attendance_id', 'action', 'old_status', 'new_status',
        'old_notes', 'new_notes', 'changed_by', 'reason',
    ];

    protected function casts(): array
    {
        return [
            'attendance_id' => 'integer',
            'changed_by' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
