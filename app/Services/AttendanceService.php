<?php

namespace App\Services;

use App\Exceptions\AppException;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AttendanceAuditLog;
use App\Models\CheckinRequest;
use App\Models\Major;
use App\Models\MakeUpClass;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public const EVENING_START_TIME = '17:30';

    public const EVENING_GRACE_MINUTES = 15;

    public const EVENING_END_TIME = '20:30';

    public function __construct(private readonly ReferenceService $reference) {}

    // -----------------------------------------------------------------------
    // Shared helpers
    // -----------------------------------------------------------------------

    public function todayStr(): string
    {
        return now()->format('Y-m-d');
    }

    public function normaliseDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $s = trim((string) $value);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m)) {
            return $m[1].'-'.$m[2].'-'.$m[3];
        }
        try {
            return Carbon::parse($s)->format('Y-m-d');
        } catch (\Throwable) {
            return $s;
        }
    }

    public function assertStatus(string $status): void
    {
        if (! in_array($status, Attendance::STATUSES, true)) {
            throw new AppException('VALIDATION', 'Invalid attendance status: '.$status, 422);
        }
    }

    public function defaultSession(SubjectAssignment $assignment): string
    {
        $assignment->loadMissing('schoolClass');

        return $assignment->schoolClass?->shift() ?? 'Morning';
    }

    public function checkinLateMinutes(string $sessionName, mixed $when): int
    {
        if (! preg_match('/evening|night/i', trim($sessionName))) {
            return 0;
        }
        if (! $when) {
            return 0;
        }
        try {
            $date = $when instanceof \DateTimeInterface
                ? Carbon::instance($when)
                : Carbon::parse((string) $when);
        } catch (\Throwable) {
            return 0;
        }
        $date = $date->timezone(config('app.timezone'));
        $scanned = $date->hour * 3600 + $date->minute * 60 + $date->second;

        [$sh, $sm] = array_map('intval', explode(':', self::EVENING_START_TIME));
        $start = $sh * 3600 + $sm * 60;
        $grace = self::EVENING_GRACE_MINUTES * 60;
        if ($scanned <= $start + $grace) {
            return 0;
        }

        return (int) floor(($scanned - $start) / 60);
    }

    public function lateMinutesFromNote(?string $notes): int
    {
        if (preg_match('/(\d+)\s*min(?:ute)?s?\s*late/i', (string) $notes, $m)) {
            return (int) $m[1];
        }

        return 0;
    }

    /**
     * Map attendance id -> earliest approved self check-in time.
     *
     * @param  array<int,int>|null  $attendanceIds
     * @return array<int, Carbon>
     */
    public function approvedCheckinTimes(?array $attendanceIds = null): array
    {
        $query = CheckinRequest::query()
            ->where('status', 'Approved')
            ->whereNotNull('attendance_id');

        if ($attendanceIds !== null) {
            if (! count($attendanceIds)) {
                return [];
            }
            $query->whereIn('attendance_id', $attendanceIds);
        }

        $map = [];
        foreach ($query->get(['attendance_id', 'requested_at']) as $request) {
            $id = (int) $request->attendance_id;
            $at = $request->requested_at;
            if (! $at) {
                continue;
            }
            if (! isset($map[$id]) || $at->lt($map[$id])) {
                $map[$id] = $at;
            }
        }

        return $map;
    }

    public function aggregate(iterable $records): array
    {
        $out = [
            'total' => 0,
            'present' => 0,
            'absent' => 0,
            'late' => 0,
            'excused' => 0,
            'attended' => 0,
            'rate' => 0,
        ];

        foreach ($records as $r) {
            $out['total']++;
            $status = is_array($r) ? ($r['status'] ?? '') : $r->status;
            match ($status) {
                'Present' => $out['present']++,
                'Absent' => $out['absent']++,
                'Late' => $out['late']++,
                'Excused' => $out['excused']++,
                default => null,
            };
        }

        $out['attended'] = $out['present'] + $out['late'];
        $out['rate'] = $out['total']
            ? round(($out['attended'] / $out['total']) * 1000) / 10
            : 0;

        return $out;
    }

    private function boolParam(mixed $value, bool $default = false): bool
    {
        return $this->reference->boolParam($value, $default);
    }

    private function attendanceKey(int|string $studentId, int|string $subjectId, int|string $classId, string $date, string $session): string
    {
        return implode('|', [$studentId, $subjectId, $classId, $date, trim($session) ?: 'Regular']);
    }

    private function findAttendanceForCheckin(SubjectAssignment $assignment, int $studentId, string $date, string $sessionName): ?Attendance
    {
        return Attendance::where('student_id', $studentId)
            ->where('subject_id', $assignment->subject_id)
            ->where('class_id', $assignment->class_id)
            ->whereDate('attendance_date', $date)
            ->where('session', $sessionName)
            ->first();
    }

    // -----------------------------------------------------------------------
    // Attendance sheet
    // -----------------------------------------------------------------------

    public function getSheet(User $user, array $payload): array
    {
        $assignment = $this->reference->getActiveAssignment((int) ($payload['assignment_id'] ?? 0));
        $this->reference->assertAssignmentAccess($user, $assignment);

        $date = $this->normaliseDate($payload['date'] ?? '') ?: $this->todayStr();
        $sessionName = trim((string) ($payload['session'] ?? ''));
        if ($sessionName === '') {
            $sessionName = $this->defaultSession($assignment);
        }

        $students = Student::where('class_id', $assignment->class_id)
            ->where('active', true)
            ->orderByRaw('LOWER(full_name) ASC')
            ->orderBy('full_name')
            ->get();

        $records = Attendance::where('class_id', $assignment->class_id)
            ->where('subject_id', $assignment->subject_id)
            ->whereDate('attendance_date', $date)
            ->where('session', $sessionName)
            ->get()
            ->keyBy('student_id');

        $checkinMap = $this->approvedCheckinTimes($records->pluck('id')->all());

        $summary = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'unmarked' => 0];
        $merged = [];

        foreach ($students as $student) {
            /** @var Attendance|null $rec */
            $rec = $records->get($student->id);
            $status = $rec?->status ?? '';
            $attendanceId = $rec?->id ?? 0;
            $attended = in_array($status, ['Present', 'Late'], true);
            $approvedAt = $attendanceId ? ($checkinMap[$attendanceId] ?? null) : null;
            $lateMinutes = 0;
            if ($status === 'Late') {
                $lateMinutes = ($approvedAt ? $this->checkinLateMinutes($sessionName, $approvedAt) : 0)
                    ?: $this->lateMinutesFromNote($rec?->notes);
            }

            match ($status) {
                'Present' => $summary['present']++,
                'Absent' => $summary['absent']++,
                'Late' => $summary['late']++,
                'Excused' => $summary['excused']++,
                default => $summary['unmarked']++,
            };

            $merged[] = [
                'student_id' => $student->id,
                'student_code' => $student->code,
                'full_name' => $student->full_name,
                'full_name_kh' => $student->full_name_kh ?? '',
                'gender' => $student->gender,
                'status' => $status,
                'notes' => $rec?->notes ?? '',
                'attendance_id' => $attendanceId,
                'check_in_at' => $attended
                    ? ($approvedAt ? $approvedAt->toIso8601String() : ($rec?->created_at?->toIso8601String() ?? ''))
                    : '',
                'check_out_at' => '',
                'late_minutes' => $lateMinutes,
            ];
        }

        return [
            'assignment' => $this->reference->assignmentToArray($assignment),
            'date' => $date,
            'session' => $sessionName,
            'students' => $merged,
            'summary' => $summary,
        ];
    }

    // -----------------------------------------------------------------------
    // Saving & corrections
    // -----------------------------------------------------------------------

    public function saveAttendance(User $user, array $payload): array
    {
        $assignment = $this->reference->getActiveAssignment((int) ($payload['assignment_id'] ?? 0));
        $this->reference->assertAssignmentAccess($user, $assignment);

        $makeup = null;
        $makeupClassId = null;
        $makeupId = (int) ($payload['makeup_class_id'] ?? 0);
        if ($makeupId > 0) {
            $makeup = MakeUpClass::find($makeupId);
            if (! $makeup) {
                throw new AppException('NOT_FOUND', 'Make-up class not found.', 404);
            }
            if ((int) $makeup->assignment_id !== (int) $assignment->id) {
                throw new AppException('VALIDATION', 'Make-up class does not belong to this assignment.', 422);
            }
            if ($makeup->status !== 'Approved') {
                throw new AppException('VALIDATION', 'Only approved make-up classes can record attendance.', 422);
            }
            if (! $user->isAdmin() && (int) $makeup->lecturer_id !== (int) $user->lecturer_id) {
                throw new AppException('FORBIDDEN', 'You are not assigned to this make-up class.', 403);
            }
            $makeupClassId = (int) $makeup->id;
        }

        $date = $this->normaliseDate($payload['date'] ?? '');
        if ($date === '' && $makeup) {
            $date = $makeup->proposed_date?->format('Y-m-d') ?? '';
        }
        if ($date === '') {
            throw new AppException('VALIDATION', 'Attendance date is required.', 422);
        }
        $sessionName = trim((string) ($payload['session'] ?? ''));
        if ($sessionName === '') {
            $sessionName = $this->defaultSession($assignment);
        }
        if ($makeup) {
            $makeupDate = $makeup->proposed_date?->format('Y-m-d') ?? '';
            if ($date !== $makeupDate) {
                throw new AppException('VALIDATION', 'Attendance date must match the approved make-up class date.', 422);
            }
            $sessionName = $makeup->sessionName();
        }
        $records = $payload['records'] ?? [];
        if (! is_array($records) || count($records) === 0) {
            throw new AppException('VALIDATION', 'No attendance records supplied.', 422);
        }

        $validStudentIds = Student::where('class_id', $assignment->class_id)
            ->where('active', true)
            ->pluck('id')
            ->mapWithKeys(fn ($id) => [(string) $id => true])
            ->all();

        $byStudent = [];
        foreach ($records as $rec) {
            $studentId = $rec['student_id'] ?? null;
            if (! $studentId || ! isset($validStudentIds[(string) $studentId])) {
                throw new AppException('VALIDATION', 'Student not in this class: '.($studentId ?: '(empty)'), 422);
            }
            $status = (string) ($rec['status'] ?? '');
            $this->assertStatus($status);
            $byStudent[(string) $studentId] = [
                'student_id' => (int) $studentId,
                'status' => $status,
                'notes' => trim((string) ($rec['notes'] ?? '')),
                'reason' => trim((string) ($rec['reason'] ?? '')),
            ];
        }
        $deduped = array_values($byStudent);

        $result = DB::transaction(function () use ($user, $assignment, $date, $sessionName, $deduped, $makeupClassId) {
            return $this->applyAttendanceRecords($user, $assignment, $date, $sessionName, $deduped, $makeupClassId);
        });

        return [
            'date' => $date,
            'session' => $sessionName,
            'saved' => count($deduped),
            'created' => $result['counts']['created'],
            'updated' => $result['counts']['updated'],
            'unchanged' => $result['counts']['unchanged'],
        ];
    }

    /**
     * Write attendance rows for one assignment/date/session.
     * The caller must already be inside a database transaction.
     *
     * @return array{counts: array{created:int,updated:int,unchanged:int}, ids: array<string,int>}
     */
    public function applyAttendanceRecords(User $user, SubjectAssignment $assignment, string $date, string $sessionName, array $records, ?int $makeupClassId = null): array
    {
        // Serialise writes for this assignment, mirroring the Apps Script lock.
        SubjectAssignment::whereKey($assignment->id)->lockForUpdate()->first();

        $now = now();
        $counts = ['created' => 0, 'updated' => 0, 'unchanged' => 0];
        $ids = [];

        foreach ($records as $rec) {
            $studentId = (int) $rec['student_id'];
            $status = (string) $rec['status'];
            $notes = trim((string) ($rec['notes'] ?? ''));
            $reason = trim((string) ($rec['reason'] ?? ''));

            $existing = Attendance::where('student_id', $studentId)
                ->where('subject_id', $assignment->subject_id)
                ->where('class_id', $assignment->class_id)
                ->whereDate('attendance_date', $date)
                ->where('session', $sessionName)
                ->lockForUpdate()
                ->first();

            if (! $existing) {
                $attendance = Attendance::create([
                    'major_id' => $assignment->major_id,
                    'academic_year_id' => $assignment->academic_year_id,
                    'semester_id' => $assignment->semester_id,
                    'class_id' => $assignment->class_id,
                    'subject_id' => $assignment->subject_id,
                    'lecturer_id' => $assignment->lecturer_id,
                    'assignment_id' => $assignment->id,
                    'makeup_class_id' => $makeupClassId,
                    'student_id' => $studentId,
                    'attendance_date' => $date,
                    'session' => $sessionName,
                    'status' => $status,
                    'notes' => $notes,
                    'recorded_by' => $user->id,
                ]);
                $this->writeAudit($attendance->id, 'CREATE', null, $status, null, $notes, $user->id, $reason);
                $ids[(string) $studentId] = $attendance->id;
                $counts['created']++;

                continue;
            }

            $ids[(string) $studentId] = $existing->id;
            $prevStatus = (string) $existing->status;
            $prevNotes = trim((string) ($existing->notes ?? ''));
            if ($prevStatus === $status && $prevNotes === $notes) {
                if ($makeupClassId && (int) $existing->makeup_class_id !== $makeupClassId) {
                    $existing->makeup_class_id = $makeupClassId;
                    $existing->save();
                }
                $counts['unchanged']++;

                continue;
            }

            $existing->status = $status;
            $existing->notes = $notes;
            $existing->recorded_by = $user->id;
            if ($makeupClassId) {
                $existing->makeup_class_id = $makeupClassId;
            }
            $existing->save();
            $this->writeAudit($existing->id, 'UPDATE', $prevStatus, $status, $prevNotes, $notes, $user->id, $reason);
            $counts['updated']++;
        }

        return ['counts' => $counts, 'ids' => $ids];
    }

    private function writeAudit(
        int $attendanceId,
        string $action,
        ?string $oldStatus,
        ?string $newStatus,
        ?string $oldNotes,
        ?string $newNotes,
        ?int $userId,
        ?string $reason,
    ): void {
        AttendanceAuditLog::create([
            'attendance_id' => $attendanceId,
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'old_notes' => $oldNotes,
            'new_notes' => $newNotes,
            'changed_by' => $userId,
            'reason' => $reason !== null && $reason !== '' ? $reason : null,
        ]);
    }

    public function updateAttendance(User $user, array $payload): array
    {
        $record = Attendance::find((int) ($payload['attendance_id'] ?? 0));
        if (! $record) {
            throw new AppException('NOT_FOUND', 'Attendance record not found.', 404);
        }
        $assignment = $this->reference->getActiveAssignment($record->assignment_id);
        $this->reference->assertAssignmentAccess($user, $assignment);

        $status = (string) ($payload['status'] ?? '');
        $this->assertStatus($status);
        $notes = array_key_exists('notes', $payload)
            ? trim((string) ($payload['notes'] ?? ''))
            : trim((string) ($record->notes ?? ''));
        $reason = trim((string) ($payload['reason'] ?? ''));

        return DB::transaction(function () use ($record, $status, $notes, $reason, $user) {
            $fresh = Attendance::whereKey($record->id)->lockForUpdate()->first();
            if (! $fresh) {
                throw new AppException('NOT_FOUND', 'Attendance record not found.', 404);
            }
            $prevNotes = trim((string) ($fresh->notes ?? ''));
            if ($fresh->status === $status && $prevNotes === $notes) {
                return ['updated' => false, 'record' => $this->formatRecord($fresh->load(['student', 'subject', 'schoolClass', 'lecturer']))];
            }

            $prevStatus = $fresh->status;
            $fresh->status = $status;
            $fresh->notes = $notes;
            $fresh->recorded_by = $user->id;
            $fresh->save();
            $this->writeAudit($fresh->id, 'UPDATE', $prevStatus, $status, $prevNotes, $notes, $user->id, $reason);

            return ['updated' => true, 'record' => $this->formatRecord($fresh->load(['student', 'subject', 'schoolClass', 'lecturer']))];
        });
    }

    // -----------------------------------------------------------------------
    // History, reports & student view
    // -----------------------------------------------------------------------

    public function scopeAttendanceQuery(User $user)
    {
        $query = Attendance::query();

        if ($user->isLecturer()) {
            $assignmentIds = SubjectAssignment::where('lecturer_id', (int) $user->lecturer_id)
                ->where('active', true)
                ->pluck('id')
                ->all();
            if (count($assignmentIds)) {
                $query->whereIn('assignment_id', $assignmentIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user->isStudent()) {
            if ($user->student_id) {
                $query->where('student_id', $user->student_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return $query;
    }

    public function getAttendanceHistory(User $user, array $payload): array
    {
        $query = $this->scopeAttendanceQuery($user);

        foreach (['assignment_id', 'class_id', 'subject_id', 'student_id'] as $field) {
            if (! empty($payload[$field])) {
                $query->where($field, (int) $payload[$field]);
            }
        }
        if (! empty($payload['from'])) {
            $query->whereDate('attendance_date', '>=', $this->normaliseDate($payload['from']));
        }
        if (! empty($payload['to'])) {
            $query->whereDate('attendance_date', '<=', $this->normaliseDate($payload['to']));
        }

        $total = (clone $query)->count();
        $all = $this->boolParam($payload['all'] ?? false);
        $pageSize = (int) ($payload['page_size'] ?? $payload['limit'] ?? 22);
        if ($pageSize <= 0) {
            $pageSize = 22;
        }
        $pageSize = min($pageSize, 200);
        $page = (int) ($payload['page'] ?? 1);
        if ($page <= 0) {
            $page = 1;
        }
        $totalPages = $all ? 1 : max(1, (int) ceil($total / $pageSize));
        if (! $all && $page > $totalPages) {
            $page = $totalPages;
        }

        $recordsQuery = (clone $query)
            ->with(['student', 'subject', 'schoolClass', 'lecturer'])
            ->orderByDesc('attendance_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! $all) {
            $recordsQuery->forPage($page, $pageSize);
        }

        $records = $recordsQuery->get();
        $checkinMap = $this->approvedCheckinTimes($records->pluck('id')->all());
        $paged = $records->map(fn (Attendance $r) => $this->formatRecord($r, $checkinMap))->all();

        return [
            'records' => $paged,
            'total' => $total,
            'page' => $all ? 1 : $page,
            'page_size' => $all ? $total : $pageSize,
            'total_pages' => $totalPages,
            'has_prev' => ! $all && $page > 1,
            'has_next' => ! $all && $page < $totalPages,
        ];
    }

    private function formatRecord(Attendance $r, ?array $checkinMap = null): array
    {
        if ($checkinMap === null) {
            $checkinMap = $this->approvedCheckinTimes([$r->id]);
        }
        $attended = in_array($r->status, ['Present', 'Late'], true);
        $approvedAt = $checkinMap[$r->id] ?? null;
        $lateMinutes = 0;
        if ($r->status === 'Late') {
            $lateMinutes = ($approvedAt ? $this->checkinLateMinutes($r->session ?: 'Regular', $approvedAt) : 0)
                ?: $this->lateMinutesFromNote($r->notes);
        }

        return [
            'attendance_id' => $r->id,
            'attendance_date' => $r->attendance_date?->format('Y-m-d'),
            'session' => $r->session ?: 'Regular',
            'status' => $r->status,
            'notes' => $r->notes,
            'student_id' => $r->student_id,
            'student_code' => $r->student?->code ?? '',
            'student_name' => $r->student?->full_name ?? '',
            'student_name_kh' => $r->student?->full_name_kh ?? '',
            'subject_id' => $r->subject_id,
            'subject_name' => $r->subject?->name ?? '',
            'subject_code' => $r->subject?->code ?? '',
            'class_id' => $r->class_id,
            'class_name' => $r->schoolClass?->name ?? '',
            'assignment_id' => $r->assignment_id,
            'makeup_class_id' => $r->makeup_class_id,
            'lecturer_name' => $r->lecturer?->full_name ?? '',
            'check_in_at' => $attended
                ? ($approvedAt ? $approvedAt->toIso8601String() : ($r->created_at?->toIso8601String() ?? ''))
                : '',
            'check_out_at' => '',
            'late_minutes' => $lateMinutes,
            'updated_at' => $r->updated_at?->toIso8601String(),
        ];
    }

    public function getAttendanceReport(User $user, array $payload): array
    {
        $query = $this->scopeAttendanceQuery($user);
        if (! empty($payload['class_id'])) {
            $query->where('class_id', (int) $payload['class_id']);
        }
        if (! empty($payload['subject_id'])) {
            $query->where('subject_id', (int) $payload['subject_id']);
        }
        if (! empty($payload['from'])) {
            $query->whereDate('attendance_date', '>=', $this->normaliseDate($payload['from']));
        }
        if (! empty($payload['to'])) {
            $query->whereDate('attendance_date', '<=', $this->normaliseDate($payload['to']));
        }

        $records = $query->get(['major_id', 'academic_year_id', 'class_id', 'subject_id', 'status']);
        $overall = $this->aggregate($records);

        $groups = $records->groupBy(fn (Attendance $r) => $r->subject_id.'|'.$r->class_id);

        $subjectIds = $records->pluck('subject_id')->unique()->values()->all();
        $classIds = $records->pluck('class_id')->unique()->values()->all();
        $majorIds = $records->pluck('major_id')->unique()->values()->all();
        $yearIds = $records->pluck('academic_year_id')->unique()->values()->all();

        $subjects = Subject::whereIn('id', $subjectIds)->get()->keyBy('id');
        $classes = SchoolClass::whereIn('id', $classIds)->get()->keyBy('id');
        $majors = Major::whereIn('id', $majorIds)->get()->keyBy('id');
        $years = AcademicYear::whereIn('id', $yearIds)->get()->keyBy('id');

        $rows = [];
        foreach ($groups as $group) {
            /** @var Attendance $first */
            $first = $group->first();
            $agg = $this->aggregate($group);
            $sub = $subjects->get($first->subject_id);
            $cls = $classes->get($first->class_id);
            $maj = $majors->get($first->major_id);
            $yr = $years->get($first->academic_year_id);

            $rows[] = [
                'subject_id' => $first->subject_id,
                'subject_name' => $sub?->name ?? '',
                'subject_code' => $sub?->code ?? '',
                'class_id' => $first->class_id,
                'class_name' => $cls?->name ?? '',
                'major_id' => $first->major_id,
                'major_name' => $maj?->name ?? '',
                'academic_year_id' => $first->academic_year_id,
                'year_id' => $first->academic_year_id,
                'year_label' => $yr?->label ?? '',
                'total' => $agg['total'],
                'present' => $agg['present'],
                'absent' => $agg['absent'],
                'late' => $agg['late'],
                'excused' => $agg['excused'],
                'attended' => $agg['attended'],
                'rate' => $agg['rate'],
            ];
        }

        usort($rows, fn (array $a, array $b) => strcasecmp($a['subject_name'], $b['subject_name']));

        return ['rows' => $rows, 'overall' => $overall];
    }

    public function getStudentAttendance(User $user, array $payload): array
    {
        if ($user->isStudent()) {
            $studentId = (int) $user->student_id;
        } else {
            $studentId = (int) (trim((string) ($payload['student_id'] ?? '')) ?: $user->student_id);
            if (! $studentId) {
                throw new AppException('VALIDATION', 'student_id is required.', 422);
            }
        }

        $student = Student::with('schoolClass')->find($studentId);
        if (! $student) {
            throw new AppException('NOT_FOUND', 'Student not found.', 404);
        }

        $records = Attendance::where('student_id', $studentId)
            ->orderByDesc('attendance_date')
            ->orderByDesc('created_at')
            ->get();

        $subjects = Subject::whereIn('id', $records->pluck('subject_id')->unique()->values()->all())
            ->get()
            ->keyBy('id');

        $overall = $this->aggregate($records);
        $subjectRows = $records->groupBy('subject_id')->map(function (Collection $group, $subjectId) use ($subjects) {
            $sub = $subjects->get($subjectId);
            $agg = $this->aggregate($group);

            return [
                'subject_id' => (int) $subjectId,
                'subject_name' => $sub?->name ?? '',
                'subject_code' => $sub?->code ?? '',
                'total' => $agg['total'],
                'present' => $agg['present'],
                'absent' => $agg['absent'],
                'late' => $agg['late'],
                'excused' => $agg['excused'],
                'attended' => $agg['attended'],
                'rate' => $agg['rate'],
            ];
        })->values()->all();
        usort($subjectRows, fn (array $a, array $b) => strcasecmp($a['subject_name'], $b['subject_name']));

        $checkinMap = $this->approvedCheckinTimes($records->pluck('id')->all());
        $history = $records->map(function (Attendance $r) use ($subjects, $checkinMap) {
            $sub = $subjects->get($r->subject_id);
            $approvedAt = $checkinMap[$r->id] ?? null;
            $lateMinutes = 0;
            if ($r->status === 'Late') {
                $lateMinutes = ($approvedAt ? $this->checkinLateMinutes($r->session ?: 'Regular', $approvedAt) : 0)
                    ?: $this->lateMinutesFromNote($r->notes);
            }

            return [
                'attendance_id' => $r->id,
                'attendance_date' => $r->attendance_date?->format('Y-m-d'),
                'session' => $r->session ?: 'Regular',
                'status' => $r->status,
                'notes' => $r->notes,
                'check_in_at' => in_array($r->status, ['Present', 'Late'], true)
                    ? ($approvedAt ? $approvedAt->toIso8601String() : ($r->created_at?->toIso8601String() ?? ''))
                    : '',
                'late_minutes' => $lateMinutes,
                'subject_id' => $r->subject_id,
                'subject_name' => $sub?->name ?? '',
                'subject_code' => $sub?->code ?? '',
            ];
        })->all();

        return [
            'student' => [
                'student_id' => $student->id,
                'student_code' => $student->code,
                'full_name' => $student->full_name,
                'full_name_kh' => $student->full_name_kh ?? '',
                'class_name' => $student->schoolClass?->name ?? '',
                'email' => $student->email,
            ],
            'overall' => $overall,
            'subjects' => $subjectRows,
            'history' => $history,
        ];
    }

    public function getAudit(array $payload): array
    {
        $query = AttendanceAuditLog::with('changedBy');
        if (! empty($payload['attendance_id'])) {
            $query->where('attendance_id', (int) $payload['attendance_id']);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->get()->map(fn (AttendanceAuditLog $l) => [
            'id' => $l->id,
            'attendance_id' => $l->attendance_id,
            'action' => $l->action,
            'old_status' => $l->old_status,
            'new_status' => $l->new_status,
            'old_notes' => $l->old_notes,
            'new_notes' => $l->new_notes,
            'changed_by' => $l->changed_by,
            'changed_by_name' => $l->changedBy?->username ?? '',
            'reason' => $l->reason,
            'changed_at' => $l->created_at?->toIso8601String(),
        ])->all();
    }

    // Used by CheckinService
    public function attendanceForCheckin(SubjectAssignment $assignment, int $studentId, string $date, string $sessionName): ?Attendance
    {
        return $this->findAttendanceForCheckin($assignment, $studentId, $date, $sessionName);
    }
}
