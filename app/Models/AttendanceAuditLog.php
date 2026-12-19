<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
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

    protected function oldStatus(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => Attendance::statusLabel($value),
            set: fn (?string $value): ?string => Attendance::statusCode($value),
        );
    }

    protected function newStatus(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => Attendance::statusLabel($value),
            set: fn (?string $value): ?string => Attendance::statusCode($value),
        );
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
