<?php

namespace App\Services;

use App\Exceptions\AppException;
use App\Models\SchoolClass;
use App\Models\SubjectAssignment;
use App\Models\TeachingNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TeachingNoteService
{
    public function __construct(private readonly ReferenceService $reference) {}

    // -----------------------------------------------------------------------
    // Listing
    // -----------------------------------------------------------------------

    public function list(User $user, array $filters = []): array
    {
        $query = TeachingNote::query()->with($this->relations());

        if (! $user->isLecturer()) {
            throw new AppException('FORBIDDEN', 'Only lecturers can view teaching notes.', 403);
        }
        if (! $user->lecturer_id) {
            throw new AppException('FORBIDDEN', 'Your lecturer profile is not linked.', 403);
        }
        $query->where('lecturer_id', (int) $user->lecturer_id);

        if (! empty($filters['assignment_id'])) {
            $query->where('assignment_id', (int) $filters['assignment_id']);
        }

        if (! empty($filters['date_from'])) {
            $from = $this->normaliseDate($filters['date_from'], 'From date');
            $query->whereDate('note_date', '>=', $from);
        }

        if (! empty($filters['date_to'])) {
            $to = $this->normaliseDate($filters['date_to'], 'To date');
            $query->whereDate('note_date', '<=', $to);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%'.mb_strtolower($search).'%';
            $query->where(function (Builder $q) use ($like) {
                $q->whereRaw('LOWER(topic) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(lesson_points) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(COALESCE(notes, '')) LIKE ?", [$like]);
            });
        }

        return $query
            ->orderByDesc('note_date')
            ->orderByDesc('start_time')
            ->orderByDesc('id')
            ->get()
            ->map(fn (TeachingNote $note) => $this->formatRow($note))
            ->all();
    }

    public function formatRow(TeachingNote $note): array
    {
        $note->loadMissing($this->relations());
        $assignment = $note->assignment ?: SubjectAssignment::find($note->assignment_id);
        $enriched = $assignment ? $this->reference->assignmentToArray($assignment) : [];

        return [
            'id' => $note->id,
            'assignment_id' => $note->assignment_id,
            'class_id' => $note->class_id,
            'class_name' => $enriched['class_name'] ?? ($note->schoolClass?->name ?? ''),
            'subject_id' => $note->subject_id,
            'subject_code' => $enriched['subject_code'] ?? ($note->subject?->code ?? ''),
            'subject_name' => $enriched['subject_name'] ?? ($note->subject?->name ?? ''),
            'major_name' => $enriched['major_name'] ?? '',
            'study_shift' => $enriched['study_shift'] ?? 'Morning',
            'shift_label' => $enriched['shift_label'] ?? 'Morning',
            'year_label' => $enriched['year_label'] ?? '',
            'semester_name' => $enriched['semester_name'] ?? '',
            'room_id' => $enriched['room_id'] ?? null,
            'room' => $enriched['room'] ?? '',
            'room_label' => $enriched['room_label'] ?? '',
            'lecturer_id' => $note->lecturer_id,
            'lecturer_name' => $enriched['lecturer_name'] ?? ($note->lecturer?->full_name ?? ''),
            'note_date' => $note->note_date?->format('Y-m-d') ?? '',
            'start_time' => (string) $note->start_time,
            'end_time' => (string) $note->end_time,
            'topic' => $note->topic,
            'lesson_points' => $note->lesson_points,
            'notes' => $note->notes ?? '',
            'created_by' => $note->created_by,
            'created_by_name' => $note->createdBy?->full_name ?: ($note->createdBy?->username ?? ''),
            'updated_by' => $note->updated_by,
            'updated_by_name' => $note->updatedBy?->full_name ?: ($note->updatedBy?->username ?? ''),
            'created_at' => $note->created_at?->toIso8601String() ?? '',
            'updated_at' => $note->updated_at?->toIso8601String() ?? '',
        ];
    }

    // -----------------------------------------------------------------------
    // Lecturer CRUD
    // -----------------------------------------------------------------------

    public function create(User $user, array $payload): array
    {
        $this->assertCanManage($user);
        $assignment = $this->resolveOwnedAssignment($user, $payload['assignment_id'] ?? null, null);

        $date = $this->normaliseDate($payload['note_date'] ?? null, 'Note date');
        [$defaultStart, $defaultEnd] = $this->defaultTimesFor($assignment);
        $startTime = trim((string) ($payload['start_time'] ?? '')) !== ''
            ? $this->normaliseTime($payload['start_time'], 'Start time')
            : $defaultStart;
        $endTime = trim((string) ($payload['end_time'] ?? '')) !== ''
            ? $this->normaliseTime($payload['end_time'], 'End time')
            : $defaultEnd;
        if ($startTime >= $endTime) {
            throw new AppException('VALIDATION', 'End time must be after start time.', 422);
        }

        $topic = $this->normaliseTopic($payload['topic'] ?? null);
        $lessonPoints = $this->normaliseLongText($payload['lesson_points'] ?? null, 'Lesson points');
        $notes = $this->normaliseOptionalLongText($payload['notes'] ?? null, 'Notes');

        $note = TeachingNote::create([
            'assignment_id' => $assignment->id,
            'lecturer_id' => $assignment->lecturer_id,
            'class_id' => $assignment->class_id,
            'subject_id' => $assignment->subject_id,
            'note_date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'topic' => $topic,
            'lesson_points' => $lessonPoints,
            'notes' => $notes,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        return $this->formatRow($note->load($this->relations()));
    }

    public function update(User $user, int $id, array $payload): array
    {
        $this->assertCanManage($user);
        $note = TeachingNote::find($id);
        if (! $note) {
            throw new AppException('NOT_FOUND', 'Teaching note not found.', 404);
        }
        if ((int) $note->lecturer_id !== (int) $user->lecturer_id) {
            throw new AppException('FORBIDDEN', 'You can only edit your own teaching notes.', 403);
        }

        $assignmentId = array_key_exists('assignment_id', $payload) ? $payload['assignment_id'] : $note->assignment_id;
        $assignment = $this->resolveOwnedAssignment($user, $assignmentId, $note);

        $date = array_key_exists('note_date', $payload)
            ? $this->normaliseDate($payload['note_date'], 'Note date')
            : $note->note_date->format('Y-m-d');
        [$defaultStart, $defaultEnd] = $this->defaultTimesFor($assignment);
        $startTime = array_key_exists('start_time', $payload)
            ? (trim((string) ($payload['start_time'] ?? '')) !== ''
                ? $this->normaliseTime($payload['start_time'], 'Start time')
                : $defaultStart)
            : (string) $note->start_time;
        $endTime = array_key_exists('end_time', $payload)
            ? (trim((string) ($payload['end_time'] ?? '')) !== ''
                ? $this->normaliseTime($payload['end_time'], 'End time')
                : $defaultEnd)
            : (string) $note->end_time;
        if ($startTime >= $endTime) {
            throw new AppException('VALIDATION', 'End time must be after start time.', 422);
        }

        $topic = array_key_exists('topic', $payload)
            ? $this->normaliseTopic($payload['topic'])
            : $note->topic;
        $lessonPoints = array_key_exists('lesson_points', $payload)
            ? $this->normaliseLongText($payload['lesson_points'], 'Lesson points')
            : $note->lesson_points;
        $notes = array_key_exists('notes', $payload)
            ? $this->normaliseOptionalLongText($payload['notes'], 'Notes')
            : $note->notes;

        $note->update([
            'assignment_id' => $assignment->id,
            'lecturer_id' => $assignment->lecturer_id,
            'class_id' => $assignment->class_id,
            'subject_id' => $assignment->subject_id,
            'note_date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'topic' => $topic,
            'lesson_points' => $lessonPoints,
            'notes' => $notes,
            'updated_by' => $user->id,
        ]);

        return $this->formatRow($note->fresh()->load($this->relations()));
    }

    public function delete(User $user, int $id): array
    {
        $this->assertCanManage($user);
        $note = TeachingNote::find($id);
        if (! $note) {
            throw new AppException('NOT_FOUND', 'Teaching note not found.', 404);
        }
        if ((int) $note->lecturer_id !== (int) $user->lecturer_id) {
            throw new AppException('FORBIDDEN', 'You can only delete your own teaching notes.', 403);
        }

        $note->delete();

        return ['deleted' => true];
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
            'assignment.room',
            'lecturer',
            'schoolClass',
            'subject',
            'createdBy',
            'updatedBy',
        ];
    }

    private function assertCanManage(User $user): void
    {
        if (! $user->isLecturer()) {
            throw new AppException('FORBIDDEN', 'Only lecturers can manage teaching notes.', 403);
        }
        if (! $user->lecturer_id) {
            throw new AppException('FORBIDDEN', 'Your lecturer profile is not linked.', 403);
        }
    }

    private function resolveOwnedAssignment(User $user, mixed $assignmentId, ?TeachingNote $existing): SubjectAssignment
    {
        $id = (int) ($assignmentId ?? 0);
        $assignment = SubjectAssignment::find($id);
        if (! $assignment) {
            throw new AppException('VALIDATION', 'Class and subject assignment is required.', 422);
        }
        if ((int) $assignment->lecturer_id !== (int) $user->lecturer_id) {
            throw new AppException('FORBIDDEN', 'You are not assigned to this class/subject.', 403);
        }
        if (! $assignment->active && (! $existing || (int) $existing->assignment_id !== (int) $assignment->id)) {
            throw new AppException('VALIDATION', 'The selected class/subject assignment is no longer active.', 422);
        }

        return $assignment;
    }

    /** @return array{0: string, 1: string} */
    private function defaultTimesFor(SubjectAssignment $assignment): array
    {
        $assignment->loadMissing('schoolClass');
        $shift = $assignment->schoolClass?->shift() ?? 'Morning';
        if ($shift === 'Evening') {
            return SchoolClass::timesForShift($shift);
        }
        $start = trim((string) ($assignment->start_time ?? ''));
        $end = trim((string) ($assignment->end_time ?? ''));
        if ($start !== '' && $end !== '' && $start < $end) {
            return [$start, $end];
        }

        return SchoolClass::timesForShift($shift);
    }

    private function normaliseDate(mixed $value, string $label): string
    {
        $s = trim((string) ($value ?? ''));
        if ($s === '') {
            throw new AppException('VALIDATION', $label.' is required.', 422);
        }
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $s);
        if (! $parsed || $parsed->format('Y-m-d') !== $s) {
            throw new AppException('VALIDATION', $label.' must be a valid date (YYYY-MM-DD).', 422);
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

    private function normaliseTopic(mixed $value): string
    {
        $s = trim((string) ($value ?? ''));
        if ($s === '') {
            throw new AppException('VALIDATION', 'Lesson topic is required.', 422);
        }
        if (mb_strlen($s) > 255) {
            throw new AppException('VALIDATION', 'Lesson topic must not exceed 255 characters.', 422);
        }

        return $s;
    }

    private function normaliseLongText(mixed $value, string $label): string
    {
        $s = trim((string) ($value ?? ''));
        if ($s === '') {
            throw new AppException('VALIDATION', $label.' are required.', 422);
        }
        if (mb_strlen($s) > 10000) {
            throw new AppException('VALIDATION', $label.' must not exceed 10000 characters.', 422);
        }

        return $s;
    }

    private function normaliseOptionalLongText(mixed $value, string $label): ?string
    {
        $s = trim((string) ($value ?? ''));
        if ($s === '') {
            return null;
        }
        if (mb_strlen($s) > 10000) {
            throw new AppException('VALIDATION', $label.' must not exceed 10000 characters.', 422);
        }

        return $s;
    }
}
