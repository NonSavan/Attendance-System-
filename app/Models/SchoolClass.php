<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    /** @var list<string> */
    public const SHIFTS = ['Morning', 'Afternoon', 'Evening'];

    /** @var array<string, string> */
    public const SHIFT_LABELS = [
        'Morning' => 'Morning',
        'Afternoon' => 'Afternoon',
        'Evening' => 'Night',
    ];

    /** @var array<string, array{0: string, 1: string}> */
    public const SHIFT_TIMES = [
        'Morning' => ['08:00', '12:00'],
        'Afternoon' => ['13:00', '17:00'],
        'Evening' => ['17:30', '20:30'],
    ];

    protected $table = 'classes';

    protected $fillable = ['major_id', 'academic_year_id', 'name', 'study_shift', 'description', 'active'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'major_id' => 'integer',
            'academic_year_id' => 'integer',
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

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'class_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(SubjectAssignment::class, 'class_id');
    }

    public static function normaliseShift(?string $shift): string
    {
        $value = trim((string) $shift);

        return in_array($value, self::SHIFTS, true) ? $value : 'Morning';
    }

    public static function labelForShift(?string $shift): string
    {
        return self::SHIFT_LABELS[self::normaliseShift($shift)] ?? 'Morning';
    }

    /** @return array{0: string, 1: string} */
    public static function timesForShift(?string $shift): array
    {
        return self::SHIFT_TIMES[self::normaliseShift($shift)];
    }

    public function shift(): string
    {
        return self::normaliseShift($this->study_shift ?? null);
    }

    public function shiftLabel(): string
    {
        return self::labelForShift($this->study_shift ?? null);
    }

    /** @return array{0: string, 1: string} */
    public function shiftTimes(): array
    {
        return self::timesForShift($this->study_shift ?? null);
    }
}
