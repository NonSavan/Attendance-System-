<?php

namespace App\Services;

use App\Exceptions\AppException;
use App\Models\MakeUpClass;
use App\Models\Room;
use App\Models\SubjectAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MakeUpClassService
{
    public function __construct(private readonly ReferenceService $reference) {}

    // -----------------------------------------------------------------------
    // Listing
    // -----------------------------------------------------------------------

    public function list(User $user, array $filters = []): array
    {
        $query = MakeUpClass::query()
            ->with([
                'assignment.major',
                'assignment.academicYear',
                'assignment.semester',
                'assignment.schoolClass',
                'assignment.subject',
                'assignment.lecturer',
                'lecturer',
                'room',
                'requestedBy',
                'decidedBy',
            ]);

        if ($user->isLecturer()) {
            $query->where('lecturer_id', (int) $user->lecturer_id);
        } elseif (! $user->isAdmin()) {
            throw new AppException('FORBIDDEN', 'You do not have permission to view make-up classes.', 403);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        $rows = $query->orderByDesc('proposed_date')->orderByDesc('start_time')->orderByDesc('id')->get();

        return $rows->map(fn (MakeUpClass $row) => $this->formatRow($row))->all();
    }

    public function availability(User $user, array $filters): array
    {
        if (! $user->isLecturer()) {
            throw new AppException('FORBIDDEN', 'Only lecturers can check make-up class availability.', 403);
        }
        if (! $user->lecturer_id) {
            throw new AppException('FORBIDDEN', 'Your lecturer profile is not linked.', 403);
        }

        $date = $this->normaliseDate($filters['date'] ?? null);
        if ($date < now()->format('Y-m-d')) {
            throw new AppException('VALIDATION', 'Proposed date cannot be in the past.', 422);
        }
        $startTime = $this->normaliseTime($filters['start_time'] ?? null, 'Start time');
        $endTime = $this->normaliseTime($filters['end_time'] ?? null, 'End time');
        if ($startTime >= $endTime) {
            throw new AppException('VALIDATION', 'End time must be after start time.', 422);
        }

        $lecturerId = (int) $user->lecturer_id;
        $dayName = Carbon::parse($date)->format('l');

        $assignments = SubjectAssignment::with([
            'major', 'academicYear', 'semester', 'schoolClass', 'subject', 'lecturer', 'room',
        ])
            ->where('lecturer_id', $lecturerId)
            ->where('active', true)
            ->get();

        $regular = SubjectAssignment::with(['schoolClass', 'subject', 'room'])
            ->where('active', true)
            ->where('day_of_week', $dayName)
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->get();

        $makeups = MakeUpClass::with(['schoolClass', 'subject', 'room'])
            ->whereDate('proposed_date', $date)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->whereIn('status', ['Pending', 'Approved'])
            ->get();

        $rooms = Room::where('active', true)->orderBy('code')->get();
        $roomAvailability = [];
        foreach ($rooms as $room) {
            $regularClash = $regular->firstWhere('room_id', $room->id);
            $makeupClash = $makeups->firstWhere('room_id', $room->id);
            $available = ! $regularClash && ! $makeupClash;
            $reason = '';
            if ($makeupClash) {
                $reason = 'Occupied by a make-up class at this time ('.$this->makeupConflictLabel($makeupClash).').';
            } elseif ($regularClash) {
                $reason = 'Occupied by a regular class at this time ('.$this->assignmentConflictLabel($regularClash).').';
            }
            $roomAvailability[$room->id] = [
                'id' => $room->id,
                'room_id' => $room->id,
                'code' => $room->code,
                'name' => $room->name,
                'building' => $room->building,
                'floor' => $room->floor,
                'capacity' => $room->capacity,
                'label' => $room->displayName(),
                'available' => $available,
                'reason' => $reason,
            ];
        }

        $rows = $assignments->map(function (SubjectAssignment $assignment) use ($lecturerId, $regular, $makeups, $roomAvailability) {
            $teacherMakeup = $makeups->firstWhere('lecturer_id', $lecturerId);
            $classMakeup = $makeups->firstWhere('class_id', $assignment->class_id);
            $teacherRegular = $regular->firstWhere('lecturer_id', $lecturerId);
            $classRegular = $regular->firstWhere('class_id', $assignment->class_id);

            $available = true;
            $reason = '';
            if ($teacherMakeup) {
                $available = false;
                $reason = 'You already have a make-up class at this time ('.$this->makeupConflictLabel($teacherMakeup).').';
            } elseif ($classMakeup) {
                $available = false;
                $reason = 'This class already has a make-up class at this time ('.$this->makeupConflictLabel($classMakeup).').';
            } elseif ($teacherRegular) {
                $available = false;
                $reason = 'You teach '.$this->assignmentConflictLabel($teacherRegular).' at this time.';
            } elseif ($classRegular) {
                $available = false;
                $reason = 'This class has a regular session ('.$this->assignmentConflictLabel($classRegular).') at this time.';
            }

            $row = $this->reference->assignmentToArray($assignment);
            $regularRoom = $assignment->room_id ? ($roomAvailability[$assignment->room_id] ?? null) : null;
            $row['available'] = $available;
            $row['reason'] = $reason;
            $row['regular_room_available'] = $regularRoom ? (bool) $regularRoom['available'] : true;
            $row['regular_room_reason'] = $regularRoom ? (string) $regularRoom['reason'] : '';

            return $row;
        })->all();

        usort($rows, function (array $a, array $b) {
            if ($a['available'] !== $b['available']) {
                return $a['available'] ? -1 : 1;
            }

            return strcasecmp(
                $a['class_name'].$a['subject_name'],
                $b['class_name'].$b['subject_name']
            );
        });

        return [
            'date' => $date,
            'day_of_week' => $dayName,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'assignments' => $rows,
            'rooms' => array_values($roomAvailability),
        ];
    }

    private function assignmentConflictLabel(SubjectAssignment $assignment): string
    {
        $subject = $assignment->subject?->code ?: ($assignment->subject?->name ?? 'another class');
        $class = $assignment->schoolClass?->name ?? '';

        return trim($subject.($class !== '' ? ' · '.$class : ''));
    }

    private function makeupConflictLabel(MakeUpClass $makeup): string
    {
        $time = substr((string) $makeup->start_time, 0, 5).'–'.substr((string) $makeup->end_time, 0, 5);
        $parts = [$time, $makeup->status];
        if ($makeup->room) {
            $parts[] = 'Room '.$makeup->room->code;
        }
        if ($makeup->subject) {
            $parts[] = $makeup->subject->code ?: $makeup->subject->name;
        }

        return implode(', ', $parts);
    }

    public function formatRow(MakeUpClass $row): array
    {
        $assignment = $row->assignment ?: SubjectAssignment::find($row->assignment_id);
        $enriched = $assignment ? $this->reference->assignmentToArray($assignment) : [];
        $room = $row->room;
        $roomId = $room?->id ?? ($enriched['room_id'] ?? null);
        $roomCode = $room?->code ?? ($enriched['room'] ?? '');
        $roomLabel = $room ? $room->displayName() : ($enriched['room_label'] ?? $roomCode);
        $date = $row->proposed_date?->format('Y-m-d') ?? '';
        $endsAt = null;
        if ($date !== '') {
            try {
                $endsAt = Carbon::parse($date.' '.$row->end_time, config('app.timezone'));
            } catch (\Throwable) {
                $endsAt = null;
            }
        }

        return [
            'id' => $row->id,
            'assignment_id' => $row->assignment_id,
            'class_id' => $row->class_id,
            'class_name' => $enriched['class_name'] ?? ($row->schoolClass?->name ?? ''),
            'subject_id' => $row->subject_id,
            'subject_code' => $enriched['subject_code'] ?? ($row->subject?->code ?? ''),
            'subject_name' => $enriched['subject_name'] ?? ($row->subject?->name ?? ''),
            'major_name' => $enriched['major_name'] ?? '',
            'year_label' => $enriched['year_label'] ?? '',
            'semester_name' => $enriched['semester_name'] ?? '',
            'room_id' => $roomId,
            'room' => $roomCode,
            'room_label' => $roomLabel,
            'lecturer_id' => $row->lecturer_id,
            'lecturer_name' => $enriched['lecturer_name'] ?? ($row->lecturer?->full_name ?? ''),
            'proposed_date' => $date,
            'start_time' => $row->start_time,
            'end_time' => $row->end_time,
            'session' => $row->sessionName(),
            'reason' => $row->reason,
            'status' => $row->status,
            'decision_note' => $row->decision_note ?? '',
            'requested_by' => $row->requested_by,
            'requested_by_name' => $row->requestedBy?->full_name ?: ($row->requestedBy?->username ?? ''),
            'decided_by' => $row->decided_by,
            'decided_by_name' => $row->decidedBy?->full_name ?: ($row->decidedBy?->username ?? ''),
            'decided_at' => $row->decided_at?->toIso8601String() ?? '',
            'created_at' => $row->created_at?->toIso8601String() ?? '',
            'is_upcoming' => $endsAt ? $endsAt->gte(now()) : ($date >= now()->format('Y-m-d')),
        ];
    }

    // -----------------------------------------------------------------------
    // Teacher submission
    // -----------------------------------------------------------------------

    public function create(User $user, array $payload): array
    {
        if (! $user->isLecturer()) {
            throw new AppException('FORBIDDEN', 'Only lecturers can submit make-up class requests.', 403);
        }
        if (! $user->lecturer_id) {
            throw new AppException('FORBIDDEN', 'Your lecturer profile is not linked.', 403);
        }

        $assignment = SubjectAssignment::with(['major', 'academicYear', 'semester', 'schoolClass', 'subject', 'lecturer'])
            ->where('active', true)
            ->find((int) ($payload['assignment_id'] ?? 0));
        if (! $assignment) {
            throw new AppException('VALIDATION', 'Class and subject assignment is required.', 422);
        }
        if ((int) $assignment->lecturer_id !== (int) $user->lecturer_id) {
            throw new AppException('FORBIDDEN', 'You are not assigned to this class/subject.', 403);
        }

        $date = $this->normaliseDate($payload['proposed_date'] ?? null);
        if ($date < now()->format('Y-m-d')) {
            throw new AppException('VALIDATION', 'Proposed date cannot be in the past.', 422);
        }

        $startTime = $this->normaliseTime($payload['start_time'] ?? null, 'Start time');
        $endTime = $this->normaliseTime($payload['end_time'] ?? null, 'End time');
        if ($startTime >= $endTime) {
            throw new AppException('VALIDATION', 'End time must be after start time.', 422);
        }

        $reason = trim((string) ($payload['reason'] ?? ''));
        if ($reason === '') {
            throw new AppException('VALIDATION', 'Reason is required.', 422);
        }
        if (mb_strlen($reason) > 2000) {
            throw new AppException('VALIDATION', 'Reason must not exceed 2000 characters.', 422);
        }

        $roomId = null;
        $roomInput = $payload['room_id'] ?? null;
        if ($roomInput !== null && $roomInput !== '' && $roomInput !== 0 && $roomInput !== '0') {
            $room = Room::where('active', true)->find((int) $roomInput);
            if (! $room) {
                throw new AppException('VALIDATION', 'Selected room is not available.', 422);
            }
            $roomId = (int) $room->id;
        } elseif ($assignment->room_id) {
            $roomId = (int) $assignment->room_id;
        }

        $this->assertNoConflict(
            (int) $assignment->lecturer_id,
            (int) $assignment->class_id,
            $date,
            $startTime,
            $endTime,
            null,
            $roomId,
        );

        $row = MakeUpClass::create([
            'assignment_id' => $assignment->id,
            'lecturer_id' => $assignment->lecturer_id,
            'class_id' => $assignment->class_id,
            'subject_id' => $assignment->subject_id,
            'room_id' => $roomId,
            'proposed_date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'reason' => $reason,
            'status' => 'Pending',
            'requested_by' => $user->id,
        ]);

        return $this->formatRow($row->load($this->relations()));
    }

    // -----------------------------------------------------------------------
    // Admin decision
    // -----------------------------------------------------------------------

    public function decide(User $user, int $id, array $payload): array
    {
        if (! $user->isAdmin()) {
            throw new AppException('FORBIDDEN', 'Only administrators can decide make-up class requests.', 403);
        }

        $row = MakeUpClass::find($id);
        if (! $row) {
            throw new AppException('NOT_FOUND', 'Make-up class request not found.', 404);
        }

        $decision = strtolower(trim((string) ($payload['decision'] ?? '')));
        if (! in_array($decision, ['approve', 'reject'], true)) {
            throw new AppException('VALIDATION', 'Decision must be approve or reject.', 422);
        }

        return DB::transaction(function () use ($row, $user, $decision, $payload) {
            $fresh = MakeUpClass::whereKey($row->id)->lockForUpdate()->first();
            if (! $fresh) {
                throw new AppException('NOT_FOUND', 'Make-up class request not found.', 404);
            }
            if ($fresh->status !== 'Pending') {
                return [
                    'updated' => false,
                    'request' => $this->formatRow($fresh->load($this->relations())),
                    'message' => 'This request has already been decided.',
                ];
            }

            $note = trim((string) ($payload['note'] ?? ''));

            if ($decision === 'approve') {
                $date = $fresh->proposed_date?->format('Y-m-d') ?? '';
                $this->assertNoConflict(
                    (int) $fresh->lecturer_id,
                    (int) $fresh->class_id,
                    $date,
                    (string) $fresh->start_time,
                    (string) $fresh->end_time,
                    (int) $fresh->id,
                    $fresh->room_id ? (int) $fresh->room_id : null,
                );
                $fresh->status = 'Approved';
            } else {
                $fresh->status = 'Rejected';
            }

            $fresh->decided_by = $user->id;
            $fresh->decided_at = now();
            $fresh->decision_note = $note !== '' ? $note : null;
            $fresh->save();

            return [
                'updated' => true,
                'request' => $this->formatRow($fresh->load($this->relations())),
            ];
        });
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /** @return array<int, string> */
    private function relations(): array
    {
        return [
            'assignment.major',
            'assignment.academicYear',
            'assignment.semester',
            'assignment.schoolClass',
            'assignment.subject',
            'assignment.lecturer',
            'lecturer',
            'room',
            'requestedBy',
            'decidedBy',
        ];
    }

    private function normaliseDate(mixed $value): string
    {
        $s = trim((string) ($value ?? ''));
        if ($s === '') {
            throw new AppException('VALIDATION', 'Proposed date is required.', 422);
        }
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $s);
        if (! $parsed || $parsed->format('Y-m-d') !== $s) {
            throw new AppException('VALIDATION', 'Proposed date must be a valid date (YYYY-MM-DD).', 422);
        }

        return $s;
    }

    private function normaliseTime(mixed $value, string $label): string
    {
        $s = trim((string) ($value ?? ''));
        if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $s)) {
            throw new AppException('VALIDATION', $label.' must be a valid time (HH:MM).', 422);
        }

        return substr($s, 0, 5);
    }

    private function assertNoConflict(
        int $lecturerId,
        int $classId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreId = null,
        ?int $roomId = null,
    ): void {
        $query = MakeUpClass::whereDate('proposed_date', $date)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->where(function ($q) use ($lecturerId, $classId, $roomId) {
                $q->where('lecturer_id', $lecturerId)->orWhere('class_id', $classId);
                if ($roomId) {
                    $q->orWhere('room_id', $roomId);
                }
            })
            ->whereIn('status', ['Pending', 'Approved']);

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw new AppException('VALIDATION', 'This time conflicts with another make-up class for this teacher, class, or room.', 422);
        }

        $dayName = Carbon::parse($date)->format('l');
        $regularConflict = SubjectAssignment::query()
            ->where('active', true)
            ->where('day_of_week', $dayName)
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->where(function ($q) use ($lecturerId, $classId, $roomId) {
                $q->where('lecturer_id', $lecturerId)->orWhere('class_id', $classId);
                if ($roomId) {
                    $q->orWhere('room_id', $roomId);
                }
            })
            ->exists();

        if ($regularConflict) {
            throw new AppException('VALIDATION', 'This time conflicts with a regular class schedule for this teacher, class, or room.', 422);
        }
    }
}
