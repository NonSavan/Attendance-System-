<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MakeUpClass extends Model
{
    public const STATUSES = ['Pending', 'Approved', 'Rejected'];

    protected $table = 'make_up_classes';

    protected $fillable = [
        'assignment_id',
        'lecturer_id',
        'class_id',
        'subject_id',
        'room_id',
        'proposed_date',
        'start_time',
        'end_time',
        'reason',
        'status',
        'requested_by',
        'decided_by',
        'decided_at',
        'decision_note',
    ];

    protected function casts(): array
    {
        return [
            'proposed_date' => 'date:Y-m-d',
            'decided_at' => 'datetime',
            'assignment_id' => 'integer',
            'lecturer_id' => 'integer',
            'class_id' => 'integer',
            'subject_id' => 'integer',
            'room_id' => 'integer',
            'requested_by' => 'integer',
            'decided_by' => 'integer',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(SubjectAssignment::class, 'assignment_id');
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'makeup_class_id');
    }

    public function sessionName(): string
    {
        return 'Make-up '.$this->start_time.'-'.$this->end_time;
    }
}
