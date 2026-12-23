<?php

namespace App\Services;

use App\Exceptions\AppException;
use App\Models\CheckinRequest;
use App\Models\CheckinSession;
use App\Models\Student;
use App\Models\SubjectAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CheckinService
{
    public const TTL_OPTIONS = [15, 30, 60];

    public const DEFAULT_TTL = 15;

    public const CODE_LENGTH = 6;

    public function __construct(
        private readonly ReferenceService $reference,
        private readonly AttendanceService $attendance,
    ) {}

    // -----------------------------------------------------------------------
    // Time helpers
    // -----------------------------------------------------------------------

    public function normaliseTtl(mixed $minutes): int
    {
        $ttl = (int) $minutes;

        return in_array($ttl, self::TTL_OPTIONS, true) ? $ttl : self::DEFAULT_TTL;
    }

    public function checkinExpired(mixed $expiresAt): bool
    {
        if (! $expiresAt) {
            return true;
        }
        $date = $expiresAt instanceof \DateTimeInterface ? Carbon::instance($expiresAt) : Carbon::parse((string) $expiresAt);

        return $date->lte(now());
    }

    public function checkinTtlOf(CheckinSession $row): int
    {
        if (! $row->created_at || ! $row->expires_at || $row->expires_at->lte($row->created_at)) {
            return self::DEFAULT_TTL;
        }

        return max(1, (int) round($row->created_at->diffInSeconds($row->expires_at) / 60));
    }

    public function checkinLateMinutes(string $sessionName, mixed $when): int
    {
        return $this->attendance->checkinLateMinutes($sessionName, $when);
    }

    public function checkinEndAt(string $attendanceDate, string $sessionName): ?Carbon
    {
        if (! preg_match('/evening|night/i', trim($sessionName))) {
            return null;
        }
        $date = $attendanceDate ?: $this->attendance->todayStr();

        try {
            return Carbon::parse($date.' '.AttendanceService::EVENING_END_TIME, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }

    public function checkinExpiresAt(string $attendanceDate, string $sessionName, int $ttlMinutes): Carbon
    {
        $minutes = $ttlMinutes > 0 ? $ttlMinutes : self::DEFAULT_TTL;
        $expires = now()->copy()->addMinutes($minutes);
        $endAt = $this->checkinEndAt($attendanceDate, $sessionName);
        if ($endAt && $endAt->lt($expires)) {
            $expires = $endAt;
        }

        return $expires;
    }

    public function assertCheckinWindowOpen(string $attendanceDate, string $sessionName): void
    {
        $endAt = $this->checkinEndAt($attendanceDate, $sessionName);
        if ($endAt && now()->gte($endAt)) {
            throw new AppException('CHECKIN_CLOSED', 'Evening check-in closes at '.AttendanceService::EVENING_END_TIME.'.', 422);
        }
    }

    public function lazyExpireCheckin(CheckinSession $row): CheckinSession
    {
        if ($row->status === 'Open' && $this->checkinExpired($row->expires_at)) {
            $now = now();
            $row->status = 'Expired';
            $row->closed_at = $now;
            $row->save();
        }

        return $row;
    }

    // -----------------------------------------------------------------------
    // Lookup helpers
    // -----------------------------------------------------------------------

    public function uniqueCheckinCode(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $usedCodes = CheckinSession::where('status', 'Open')
            ->pluck('code')
            ->mapWithKeys(fn ($c) => [strtoupper((string) $c) => true])
            ->all();

        for ($attempt = 0; $attempt < 50; $attempt++) {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
            if (! isset($usedCodes[$code])) {
                return $code;
            }
        }

        return substr((string) now()->getTimestampMs(), -self::CODE_LENGTH);
    }

    public function resolveCheckinSession(array $payload): CheckinSession
    {
        $token = trim((string) ($payload['token'] ?? ''));
        $code = strtoupper(trim((string) ($payload['code'] ?? '')));

        $row = null;
        if ($token !== '') {
            $row = CheckinSession::where('token', $token)->first();
        }
        if (! $row && $code !== '') {
            $row = CheckinSession::whereRaw('UPPER(code) = ?', [$code])
                ->orderByDesc('created_at')
                ->first();
        }
        if (! $row) {
            throw new AppException('CHECKIN_NOT_FOUND', 'Check-in session not found.', 404);
        }

        return $this->lazyExpireCheckin($row);
    }

    private function findStudentForUser(User $user): Student
    {
        $student = $user->student_id ? Student::find($user->student_id) : null;
        if (! $student || ! $student->active) {
            throw new AppException('FORBIDDEN', 'Your student record is not available.', 403);
        }

        return $student;
    }

    private function assertStudentInAssignment(Student $student, SubjectAssignment $assignment): void
    {
        if ((int) $student->class_id !== (int) $assignment->class_id) {
            throw new AppException('NOT_IN_CLASS', 'You are not enrolled in this class.', 403);
        }
    }

    private function latestRequest(int $checkinSessionId, int $studentId): ?CheckinRequest
    {
        return CheckinRequest::where('checkin_session_id', $checkinSessionId)
            ->where('student_id', $studentId)
            ->orderByDesc('requested_at')
            ->orderByDesc('id')
            ->first();
    }

    // -----------------------------------------------------------------------
    // Views
    // -----------------------------------------------------------------------

    public function checkinSessionView(CheckinSession $row, bool $includeSecret): array
    {
        $assignment = $row->assignment ?: SubjectAssignment::find($row->assignment_id);
        $enriched = $assignment ? $this->reference->assignmentToArray($assignment) : [];

        $out = [
            'checkin_session_id' => $row->id,
            'assignment_id' => $row->assignment_id,
            'attendance_date' => $row->attendance_date?->format('Y-m-d'),
            'session' => trim((string) $row->session) ?: 'Regular',
            'status' => $row->status,
            'expires_at' => $row->expires_at?->toIso8601String(),
            'ttl_minutes' => $this->checkinTtlOf($row),
            'created_at' => $row->created_at?->toIso8601String(),
            'closed_at' => $row->closed_at?->toIso8601String() ?? '',
            'major_id' => $row->major_id,
            'class_id' => $row->class_id,
            'subject_id' => $row->subject_id,
            'lecturer_id' => $row->lecturer_id,
            'class_name' => $enriched['class_name'] ?? '',
            'subject_code' => $enriched['subject_code'] ?? '',
            'subject_name' => $enriched['subject_name'] ?? '',
            'lecturer_name' => $enriched['lecturer_name'] ?? '',
        ];
        if ($includeSecret) {
            $out['token'] = $row->token;
            $out['code'] = $row->code;
        }

        return $out;
    }

    public function requestView(CheckinRequest $r, string $sessionName): array
    {
        $lateMinutes = $this->checkinLateMinutes($sessionName, $r->requested_at);

        return [
            'request_id' => $r->id,
            'status' => $r->status,
            'requested_at' => $r->requested_at?->toIso8601String(),
            'decided_at' => $r->decided_at?->toIso8601String() ?? '',
            'attendance_id' => $r->attendance_id,
            'note' => $r->note ?? '',
            'late_minutes' => $lateMinutes,
            'suggested_status' => $lateMinutes > 0 ? 'Late' : 'Present',
        ];
    }

    // -----------------------------------------------------------------------
    // Lecturer actions
    // -----------------------------------------------------------------------

    public function startCheckin(User $user, array $payload): array
    {
        $assignment = $this->reference->getActiveAssignment((int) ($payload['assignment_id'] ?? 0));
        $this->reference->assertAssignmentAccess($user, $assignment);

        $date = $this->attendance->normaliseDate($payload['date'] ?? '') ?: $this->attendance->todayStr();
        $sessionName = trim((string) ($payload['session'] ?? ''));
        if ($sessionName === '') {
            $sessionName = $this->attendance->defaultSession($assignment);
        }
        $ttl = $this->normaliseTtl($payload['ttl_minutes'] ?? $payload['ttlMinutes'] ?? 15);
        $this->assertCheckinWindowOpen($date, $sessionName);
        $force = $this->reference->boolParam($payload['force'] ?? false);

        return DB::transaction(function () use ($user, $assignment, $date, $sessionName, $ttl, $force) {
            $rows = CheckinSession::where('assignment_id', $assignment->id)
                ->whereDate('attendance_date', $date)
                ->where('session', $sessionName)
                ->where('status', 'Open')
                ->lockForUpdate()
                ->get();

            $existing = null;
            $now = now();
            foreach ($rows as $row) {
                if ($this->checkinExpired($row->expires_at)) {
                    $row->status = 'Expired';
                    $row->closed_at = $now;
                    $row->save();
                } elseif (! $existing) {
                    $existing = $row;
                }
            }

            if ($existing && ! $force) {
                if ($ttl !== $this->checkinTtlOf($existing)) {
                    $existing->expires_at = $this->checkinExpiresAt($date, $sessionName, $ttl);
                    $existing->save();
                }
                $out = $this->checkinSessionView($existing, true);
                $out['resumed'] = true;

                return $out;
            }

            if ($existing && $force) {
                $existing->status = 'Closed';
                $existing->closed_at = $now;
                $existing->save();
            }

            $token = bin2hex(random_bytes(32));
            $code = $this->uniqueCheckinCode();
            $expiresAt = $this->checkinExpiresAt($date, $sessionName, $ttl);

            $row = CheckinSession::create([
                'assignment_id' => $assignment->id,
                'major_id' => $assignment->major_id,
                'academic_year_id' => $assignment->academic_year_id,
                'semester_id' => $assignment->semester_id,
                'class_id' => $assignment->class_id,
                'subject_id' => $assignment->subject_id,
                'lecturer_id' => $assignment->lecturer_id,
                'attendance_date' => $date,
                'session' => $sessionName,
                'token' => $token,
                'code' => $code,
                'status' => 'Open',
                'expires_at' => $expiresAt,
                'created_by' => $user->id,
            ]);

            $out = $this->checkinSessionView($row, true);
            $out['resumed'] = false;

            return $out;
        });
    }

    public function getCheckinRequests(User $user, array $payload): array
    {
        $row = CheckinSession::find((int) ($payload['checkin_session_id'] ?? 0));
        if (! $row) {
            throw new AppException('NOT_FOUND', 'Check-in session not found.', 404);
        }
        $assignment = $this->reference->getActiveAssignment($row->assignment_id);
        $this->reference->assertAssignmentAccess($user, $assignment);
        $row = $this->lazyExpireCheckin($row);

        $students = Student::whereIn('id', $row->requests()->pluck('student_id')->all())
            ->get()
            ->keyBy('id');

        $summary = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'expired' => 0];
        $requests = $row->requests()->orderBy('requested_at')->orderBy('id')->get()->map(function (CheckinRequest $r) use ($students, $row, &$summary) {
            $key = strtolower((string) $r->status);
            if (isset($summary[$key])) {
                $summary[$key]++;
            }
            $student = $students->get($r->student_id);

            return array_merge($this->requestView($r, trim((string) $row->session) ?: 'Regular'), [
                'student_id' => $r->student_id,
                'student_code' => $student?->code ?? '',
                'student_name' => $student?->full_name ?? '',
            ]);
        })->all();

        usort($requests, function (array $a, array $b) {
            $ap = $a['status'] === 'Pending' ? 0 : 1;
            $bp = $b['status'] === 'Pending' ? 0 : 1;
            if ($ap !== $bp) {
                return $ap <=> $bp;
            }

            return strcmp((string) $a['requested_at'], (string) $b['requested_at']);
        });

        return [
            'checkin_session' => $this->checkinSessionView($row, true),
            'requests' => $requests,
            'summary' => $summary,
        ];
    }

    public function decideCheckin(User $user, array $payload): array
    {
        $request = CheckinRequest::find((int) ($payload['request_id'] ?? 0));
        if (! $request) {
            throw new AppException('NOT_FOUND', 'Check-in request not found.', 404);
        }
        $checkin = CheckinSession::find($request->checkin_session_id);
        if (! $checkin) {
            throw new AppException('NOT_FOUND', 'Check-in session not found.', 404);
        }
        $assignment = $this->reference->getActiveAssignment($checkin->assignment_id);
        $this->reference->assertAssignmentAccess($user, $assignment);

        $decision = strtolower(trim((string) ($payload['decision'] ?? '')));
        if (! in_array($decision, ['approve', 'reject'], true)) {
            throw new AppException('VALIDATION', 'Decision must be approve or reject.', 422);
        }
        $requestedStatus = trim((string) ($payload['status'] ?? ''));
        if ($decision === 'approve' && $requestedStatus !== '' && ! in_array($requestedStatus, ['Present', 'Late'], true)) {
            throw new AppException('VALIDATION', 'Approved status must be Present or Late.', 422);
        }
        $sessionName = trim((string) $checkin->session) ?: 'Regular';

        return DB::transaction(function () use ($user, $request, $checkin, $assignment, $decision, $requestedStatus, $sessionName) {
            $fresh = CheckinRequest::whereKey($request->id)->lockForUpdate()->first();
            if (! $fresh || $fresh->status !== 'Pending') {
                return [
                    'updated' => false,
                    'request_id' => $request->id,
                    'status' => $fresh?->status ?? '',
                    'message' => 'This request has already been decided.',
                ];
            }

            $now = now();
            $lateMinutes = $this->checkinLateMinutes($sessionName, $fresh->requested_at);
            $suggestedStatus = $lateMinutes > 0 ? 'Late' : 'Present';

            if ($decision === 'reject') {
                $fresh->status = 'Rejected';
                $fresh->decided_by = $user->id;
                $fresh->decided_at = $now;
                $reason = trim((string) ($payload['reason'] ?? ''));
                if ($reason !== '') {
                    $fresh->note = $reason;
                }
                $fresh->save();

                return [
                    'updated' => true,
                    'request_id' => $fresh->id,
                    'status' => 'Rejected',
                    'late_minutes' => $lateMinutes,
                    'suggested_status' => $suggestedStatus,
                ];
            }

            $approvedStatus = $requestedStatus !== '' ? $requestedStatus : $suggestedStatus;
            $date = $checkin->attendance_date->format('Y-m-d');
            $existing = $this->attendance->attendanceForCheckin($assignment, $fresh->student_id, $date, $sessionName);

            if ($existing) {
                $fresh->status = 'Approved';
                $fresh->decided_by = $user->id;
                $fresh->decided_at = $now;
                $fresh->attendance_id = $existing->id;
                $fresh->note = trim((string) ($fresh->note ?? '')) ?: 'Already recorded';
                $fresh->save();

                return [
                    'updated' => true,
                    'request_id' => $fresh->id,
                    'status' => 'Approved',
                    'attendance_id' => $existing->id,
                    'created' => 0,
                    'updated_rows' => 0,
                    'unchanged' => 1,
                    'late_minutes' => $lateMinutes,
                    'suggested_status' => $suggestedStatus,
                ];
            }

            $qrNote = ($approvedStatus === 'Late' && $lateMinutes > 0)
                ? 'QR check-in - '.$lateMinutes.' min late'
                : 'QR check-in';
            $studentNote = trim((string) ($fresh->note ?? ''));
            if ($studentNote !== '') {
                $qrNote .= ' - '.$studentNote;
            }

            $result = $this->attendance->applyAttendanceRecords($user, $assignment, $date, $sessionName, [[
                'student_id' => $fresh->student_id,
                'status' => $approvedStatus,
                'notes' => $qrNote,
            ]]);
            $attendanceId = $result['ids'][(string) $fresh->student_id] ?? 0;

            $fresh->status = 'Approved';
            $fresh->decided_by = $user->id;
            $fresh->decided_at = $now;
            $fresh->attendance_id = $attendanceId;
            $fresh->save();

            return [
                'updated' => true,
                'request_id' => $fresh->id,
                'status' => 'Approved',
                'attendance_id' => $attendanceId,
                'created' => $result['counts']['created'],
                'updated_rows' => $result['counts']['updated'],
                'unchanged' => $result['counts']['unchanged'],
                'late_minutes' => $lateMinutes,
                'suggested_status' => $suggestedStatus,
            ];
        });
    }

    public function approveAllCheckin(User $user, array $payload): array
    {
        $row = CheckinSession::find((int) ($payload['checkin_session_id'] ?? 0));
        if (! $row) {
            throw new AppException('NOT_FOUND', 'Check-in session not found.', 404);
        }
        $assignment = $this->reference->getActiveAssignment($row->assignment_id);
        $this->reference->assertAssignmentAccess($user, $assignment);

        $selectedStatuses = $payload['statuses'] ?? [];
        if (! is_array($selectedStatuses)) {
            $selectedStatuses = [];
        }

        $pendingIds = CheckinRequest::where('checkin_session_id', $row->id)
            ->where('status', 'Pending')
            ->orderBy('requested_at')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        foreach ($pendingIds as $requestId) {
            $status = trim((string) ($selectedStatuses[$requestId] ?? $selectedStatuses[(string) $requestId] ?? ''));
            if ($status !== '' && ! in_array($status, ['Present', 'Late'], true)) {
                throw new AppException('VALIDATION', 'Approved status must be Present or Late.', 422);
            }
        }

        $results = DB::transaction(function () use ($user, $pendingIds, $selectedStatuses) {
            $out = [];
            foreach ($pendingIds as $requestId) {
                $status = trim((string) ($selectedStatuses[$requestId] ?? $selectedStatuses[(string) $requestId] ?? ''));
                $out[] = $this->decideCheckin($user, [
                    'request_id' => $requestId,
                    'decision' => 'approve',
                    'status' => $status,
                ]);
            }

            return $out;
        });

        $approved = 0;
        foreach ($results as $result) {
            if (($result['status'] ?? '') === 'Approved') {
                $approved++;
            }
        }

        $data = $this->getCheckinRequests($user, ['checkin_session_id' => $row->id]);

        return [
            'approved' => $approved,
            'total' => count($pendingIds),
            'results' => $results,
            'requests' => $data['requests'],
            'summary' => $data['summary'],
        ];
    }

    public function updateCheckinDuration(User $user, array $payload): array
    {
        $row = CheckinSession::find((int) ($payload['checkin_session_id'] ?? 0));
        if (! $row) {
            throw new AppException('NOT_FOUND', 'Check-in session not found.', 404);
        }
        $assignment = $this->reference->getActiveAssignment($row->assignment_id);
        $this->reference->assertAssignmentAccess($user, $assignment);
        $ttl = $this->normaliseTtl($payload['ttl_minutes'] ?? $payload['ttlMinutes'] ?? 15);

        return DB::transaction(function () use ($row, $ttl) {
            $fresh = CheckinSession::whereKey($row->id)->lockForUpdate()->first();
            if (! $fresh) {
                throw new AppException('NOT_FOUND', 'Check-in session not found.', 404);
            }
            $fresh = $this->lazyExpireCheckin($fresh);
            if ($fresh->status !== 'Open') {
                throw new AppException('CHECKIN_CLOSED', 'This check-in session is closed or has expired.', 422);
            }
            $date = $fresh->attendance_date->format('Y-m-d');
            $sessionName = trim((string) $fresh->session) ?: 'Regular';
            $this->assertCheckinWindowOpen($date, $sessionName);
            $fresh->expires_at = $this->checkinExpiresAt($date, $sessionName, $ttl);
            $fresh->save();

            return $this->checkinSessionView($fresh, true);
        });
    }

    public function closeCheckin(User $user, array $payload): array
    {
        $row = CheckinSession::find((int) ($payload['checkin_session_id'] ?? 0));
        if (! $row) {
            throw new AppException('NOT_FOUND', 'Check-in session not found.', 404);
        }
        $assignment = $this->reference->getActiveAssignment($row->assignment_id);
        $this->reference->assertAssignmentAccess($user, $assignment);

        return DB::transaction(function () use ($row, $user) {
            $fresh = CheckinSession::whereKey($row->id)->lockForUpdate()->first();
            if (! $fresh) {
                throw new AppException('NOT_FOUND', 'Check-in session not found.', 404);
            }
            $now = now();
            if ($fresh->status !== 'Closed') {
                $fresh->status = 'Closed';
                $fresh->closed_at = $now;
                $fresh->save();
            }

            $expired = 0;
            $pending = CheckinRequest::where('checkin_session_id', $fresh->id)
                ->where('status', 'Pending')
                ->lockForUpdate()
                ->get();
            foreach ($pending as $request) {
                $request->status = 'Expired';
                $request->decided_by = $user->id;
                $request->decided_at = $now;
                $request->note = trim((string) ($request->note ?? '')) ?: 'Session closed';
                $request->save();
                $expired++;
            }

            return [
                'closed' => true,
                'checkin_session_id' => $fresh->id,
                'expired_requests' => $expired,
            ];
        });
    }

    // -----------------------------------------------------------------------
    // Student actions
    // -----------------------------------------------------------------------

    public function getCheckinSession(User $user, array $payload): array
    {
        $row = $this->resolveCheckinSession($payload);
        if ($row->status !== 'Open') {
            throw new AppException('CHECKIN_CLOSED', 'This check-in session is closed or has expired.', 422);
        }
        $sessionName = trim((string) $row->session) ?: 'Regular';
        $date = $row->attendance_date->format('Y-m-d');
        $this->assertCheckinWindowOpen($date, $sessionName);

        $assignment = $this->reference->getActiveAssignment($row->assignment_id);
        $student = $this->findStudentForUser($user);
        $this->assertStudentInAssignment($student, $assignment);

        $request = $this->latestRequest($row->id, $student->id);
        $recorded = $this->attendance->attendanceForCheckin($assignment, $student->id, $date, $sessionName);

        return [
            'checkin_session' => $this->checkinSessionView($row, false),
            'student' => [
                'student_id' => $student->id,
                'student_code' => $student->code,
                'full_name' => $student->full_name,
            ],
            'request' => $request ? $this->requestView($request, $sessionName) : null,
            'already_recorded' => (bool) $recorded,
        ];
    }

    public function submitCheckin(User $user, array $payload): array
    {
        $row = $this->resolveCheckinSession($payload);
        if ($row->status !== 'Open') {
            throw new AppException('CHECKIN_CLOSED', 'This check-in session is closed or has expired.', 422);
        }
        $sessionName = trim((string) $row->session) ?: 'Regular';
        $date = $row->attendance_date->format('Y-m-d');
        $this->assertCheckinWindowOpen($date, $sessionName);

        $assignment = $this->reference->getActiveAssignment($row->assignment_id);
        $student = $this->findStudentForUser($user);
        $this->assertStudentInAssignment($student, $assignment);
        $note = trim((string) ($payload['note'] ?? ''));

        return DB::transaction(function () use ($row, $assignment, $student, $sessionName, $date, $note) {
            $latest = CheckinRequest::where('checkin_session_id', $row->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($latest && $latest->status === 'Approved') {
                $approvedLate = $this->checkinLateMinutes($sessionName, $latest->requested_at);

                return [
                    'status' => 'Approved',
                    'request_id' => $latest->id,
                    'attendance_id' => $latest->attendance_id,
                    'late_minutes' => $approvedLate,
                    'suggested_status' => $approvedLate > 0 ? 'Late' : 'Present',
                ];
            }
            if ($latest && $latest->status === 'Pending') {
                $pendingLate = $this->checkinLateMinutes($sessionName, $latest->requested_at);

                return [
                    'status' => 'Pending',
                    'request_id' => $latest->id,
                    'requested_at' => $latest->requested_at?->toIso8601String(),
                    'late_minutes' => $pendingLate,
                    'suggested_status' => $pendingLate > 0 ? 'Late' : 'Present',
                ];
            }
            if ($latest && $latest->status === 'Rejected') {
                throw new AppException('CHECKIN_REJECTED', 'Your check-in was rejected by the lecturer.', 422);
            }
            if ($latest && $latest->status === 'Expired') {
                throw new AppException('CHECKIN_CLOSED', 'This check-in session is closed or has expired.', 422);
            }

            $now = now();
            $lateMinutes = $this->checkinLateMinutes($sessionName, $now);
            $recorded = $this->attendance->attendanceForCheckin($assignment, $student->id, $date, $sessionName);

            if ($recorded) {
                $request = $latest ?: new CheckinRequest([
                    'checkin_session_id' => $row->id,
                    'assignment_id' => $assignment->id,
                    'student_id' => $student->id,
                ]);
                $request->status = 'Approved';
                $request->requested_at = $now;
                $request->decided_by = null;
                $request->decided_at = $now;
                $request->attendance_id = $recorded->id;
                $request->note = 'Already recorded';
                $request->save();

                return [
                    'status' => 'AlreadyRecorded',
                    'request_id' => $request->id,
                    'attendance_id' => $recorded->id,
                    'late_minutes' => $lateMinutes,
                    'suggested_status' => $lateMinutes > 0 ? 'Late' : 'Present',
                ];
            }

            $request = $latest ?: new CheckinRequest([
                'checkin_session_id' => $row->id,
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
            ]);
            $request->status = 'Pending';
            $request->requested_at = $now;
            $request->decided_by = null;
            $request->decided_at = null;
            $request->attendance_id = null;
            $request->note = $note !== '' ? $note : null;
            $request->save();

            return [
                'status' => 'Pending',
                'request_id' => $request->id,
                'requested_at' => $request->requested_at?->toIso8601String(),
                'late_minutes' => $lateMinutes,
                'suggested_status' => $lateMinutes > 0 ? 'Late' : 'Present',
            ];
        });
    }
}
