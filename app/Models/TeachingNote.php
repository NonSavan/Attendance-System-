<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeachingNote extends Model
{
    protected $fillable = [
        'assignment_id',
        'lecturer_id',
        'class_id',
        'subject_id',
        'note_date',
        'start_time',
        'end_time',
        'topic',
        'lesson_points',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'note_date' => 'date:Y-m-d',
            'assignment_id' => 'integer',
            'lecturer_id' => 'integer',
            'class_id' => 'integer',
            'subject_id' => 'integer',
            'created_by' => 'integer',
            'updated_by' => 'integer',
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
