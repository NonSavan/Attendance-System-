<?php

namespace App\Http\Controllers;

use App\Models\Lecturer;
use App\Models\Major;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\ReferenceService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReferenceService $reference,
        private readonly AttendanceService $attendance,
    ) {}

    public function index()
    {
        return Inertia::render('Dashboard');
    }

    public function data(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $today = $this->attendance->todayStr();

        $majorsQuery = Major::where('active', true);
        $subjectsQuery = Subject::where('active', true);
        $lecturersQuery = Lecturer::where('active', true);
        $studentsQuery = Student::where('active', true);
        $classesQuery = SchoolClass::where('active', true);
        $assignmentsQuery = SubjectAssignment::where('active', true);

        if ($user->isLecturer()) {
            $assignmentsQuery->where('lecturer_id', (int) $user->lecturer_id);
            $assignmentIds = (clone $assignmentsQuery)->pluck('id')->all();

            $classIds = SubjectAssignment::whereIn('id', $assignmentIds)->pluck('class_id')->unique()->values()->all();
            $subjectIds = SubjectAssignment::whereIn('id', $assignmentIds)->pluck('subject_id')->unique()->values()->all();

            $studentsQuery->whereIn('class_id', $classIds);
            $classesQuery->whereIn('id', $classIds);
            $subjectsQuery->whereIn('id', $subjectIds);
            $lecturersQuery->where('id', (int) $user->lecturer_id);
        }

        $counts = [
            'majors' => $majorsQuery->count(),
            'subjects' => $subjectsQuery->count(),
            'lecturers' => $lecturersQuery->count(),
            'students' => $studentsQuery->count(),
            'classes' => $classesQuery->count(),
            'assignments' => $assignmentsQuery->count(),
        ];

        $recordsQuery = $this->attendance->scopeAttendanceQuery($user);
        $todayRecords = (clone $recordsQuery)->whereDate('attendance_date', $today)->get();

        $sessionKeys = [];
        foreach ($todayRecords as $r) {
            $sessionKeys[$r->assignment_id.'|'.$r->attendance_date?->format('Y-m-d').'|'.($r->session ?: 'Regular')] = true;
        }

        $report = $this->attendance->getAttendanceReport($user, []);
        $recent = $this->attendance->getAttendanceHistory($user, ['limit' => 10]);

        return response()->json([
            'role' => $user->role,
            'full_name' => $user->full_name ?: $user->username,
            'counts' => $counts,
            'today' => [
                'date' => $today,
                'summary' => $this->attendance->aggregate($todayRecords),
                'sessions_marked' => count($sessionKeys),
            ],
            'attendance_by_subject' => $report['rows'],
            'recent_records' => $recent['records'],
        ]);
    }
}
