<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AttendanceFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function assignment(): array
    {
        $assignments = $this->actingAs(User::where('username', 'admin')->firstOrFail())
            ->getJson('/api/assignments')
            ->assertOk()
            ->json();

        $this->assertCount(5, $assignments);

        return collect($assignments)->firstWhere('class_name', 'NE Year 3 - Group A');
    }

    public function test_attendance_sheet_save_upsert_report_history_and_correction(): void
    {
        $assignment = $this->assignment();
        $assignmentId = $assignment['assignment_id'];
        $date = '2026-12-18';

        $sheet = $this->getJson("/api/attendance/sheet?assignment_id={$assignmentId}&date={$date}&session=Regular")
            ->assertOk()
            ->assertJsonPath('summary.unmarked', 24)
            ->assertJsonCount(24, 'students');

        $students = $sheet->json('students');
        $khmerStudent = collect($students)->firstWhere('student_code', 'NPIC25533');
        $this->assertSame('ដា ម៉ាលីន', $khmerStudent['full_name_kh']);
        $first = $students[0]['student_id'];
        $second = $students[1]['student_id'];
        $third = $students[2]['student_id'];

        $this->postJson('/api/attendance/save', [
            'assignment_id' => $assignmentId,
            'date' => $date,
            'session' => 'Regular',
            'records' => [
                ['student_id' => $first, 'status' => 'Present', 'notes' => 'On time'],
                ['student_id' => $second, 'status' => 'Absent', 'notes' => ''],
                ['student_id' => $third, 'status' => 'Late', 'notes' => '5 min late'],
            ],
        ])->assertOk()
            ->assertJsonPath('created', 3)
            ->assertJsonPath('updated', 0);

        $this->postJson('/api/attendance/save', [
            'assignment_id' => $assignmentId,
            'date' => $date,
            'session' => 'Regular',
            'records' => [
                ['student_id' => $first, 'status' => 'Present', 'notes' => 'On time'],
                ['student_id' => $second, 'status' => 'Excused', 'notes' => 'Sick leave'],
                ['student_id' => $first, 'status' => 'Late', 'notes' => 'Duplicate upsert'],
            ],
        ])->assertOk()
            ->assertJsonPath('created', 0)
            ->assertJsonPath('updated', 2);

        $refreshed = $this->getJson("/api/attendance/sheet?assignment_id={$assignmentId}&date={$date}&session=Regular")
            ->assertOk()
            ->assertJsonPath('summary.late', 2)
            ->assertJsonPath('summary.excused', 1);

        $raw = DB::table('attendances')
            ->whereDate('attendance_date', $date)
            ->pluck('status', 'student_id');
        $this->assertSame('L', $raw[$first]);
        $this->assertSame('E', $raw[$second]);
        $this->assertSame('L', $raw[$third]);

        $row = collect($refreshed->json('students'))->firstWhere('student_id', $second);
        $this->assertSame('Excused', $row['status']);
        $this->assertSame('Sick leave', $row['notes']);

        $history = $this->getJson('/api/attendance/history')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('page_size', 22)
            ->assertJsonPath('total_pages', 1)
            ->assertJsonCount(3, 'records');

        $khmerRecord = collect($history->json('records'))->firstWhere('student_id', $third);
        $this->assertSame('ដា ម៉ាលីន', $khmerRecord['student_name_kh']);

        $pageTwo = $this->getJson('/api/attendance/history?page_size=2&page=2')
            ->assertOk()
            ->assertJsonPath('page', 2)
            ->assertJsonPath('total_pages', 2)
            ->assertJsonCount(1, 'records')
            ->assertJsonPath('has_prev', true)
            ->assertJsonPath('has_next', false);

        $this->assertNotEmpty($pageTwo->json('records'));

        $this->getJson('/api/attendance/report')
            ->assertOk()
            ->assertJsonPath('overall.total', 3)
            ->assertJsonPath('overall.late', 2)
            ->assertJsonPath('overall.excused', 1);

        $record = $history->json('records.0');

        $this->postJson('/api/attendance/update', [
            'attendance_id' => $record['attendance_id'],
            'status' => 'Present',
            'notes' => 'Corrected',
            'reason' => 'Verified with lecturer',
        ])->assertOk()
            ->assertJsonPath('updated', true)
            ->assertJsonPath('record.status', 'Present');

        $this->assertSame('P', DB::table('attendance_audit_logs')
            ->where('attendance_id', $record['attendance_id'])
            ->orderByDesc('id')
            ->value('new_status'));

        $audit = $this->getJson('/api/attendance/audit?attendance_id='.$record['attendance_id'])
            ->assertOk()
            ->json();

        $this->assertCount(2, $audit);
        $this->assertSame('Verified with lecturer', collect($audit)->firstWhere('reason', 'Verified with lecturer')['reason']);

        $this->getJson('/api/attendance/history?all=true')
            ->assertOk()
            ->assertJsonCount(3, 'records');
    }

    public function test_student_is_restricted_and_sees_own_attendance(): void
    {
        $student = User::where('username', 'g20-02')->firstOrFail();
        $this->actingAs($student);

        $this->getJson('/api/dashboard')->assertForbidden();
        $this->getJson('/api/assignments')->assertForbidden();
        $this->getJson('/api/attendance/history')->assertForbidden();

        $this->getJson('/api/attendance/student')
            ->assertOk()
            ->assertJsonPath('student.full_name', 'KONG NATHEANG');

        $this->postJson('/api/attendance/save', [
            'assignment_id' => 1,
            'date' => '2026-12-18',
            'session' => 'Regular',
            'records' => [],
        ])->assertForbidden();
    }

    public function test_lecturer_only_sees_assigned_assignments(): void
    {
        $lecturer = User::where('username', 'kann.sambath')->firstOrFail();
        $assignments = $this->actingAs($lecturer)->getJson('/api/assignments')->assertOk()->json();

        $this->assertNotEmpty($assignments);
        $this->assertTrue(collect($assignments)->every(fn ($a) => $a['lecturer_id'] === $lecturer->lecturer_id));

        $this->getJson('/api/admin/majors')->assertForbidden();
        $this->getJson('/api/backup/info')->assertForbidden();
    }
}
