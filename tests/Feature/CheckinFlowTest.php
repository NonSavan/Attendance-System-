<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CheckinFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function assignmentId(User $admin, ?Carbon $at = null): int
    {
        if ($at) {
            Carbon::setTestNow($at);
        }

        $assignments = $this->actingAs($admin)->getJson('/api/assignments')->assertOk()->json();

        return collect($assignments)->firstWhere('class_name', 'NE Year 3 - Group A')['assignment_id'];
    }

    public function test_qr_checkin_start_submit_approve_and_close(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $student = User::where('username', 'g20-02')->firstOrFail();
        $date = now()->toDateString();
        $assignmentId = $this->assignmentId($admin);

        $start = $this->postJson('/api/checkin/start', [
            'assignment_id' => $assignmentId,
            'date' => $date,
            'session' => 'Regular',
            'ttl_minutes' => 15,
        ])->assertOk()
            ->assertJsonPath('status', 'Open')
            ->assertJsonPath('ttl_minutes', 15);

        $this->assertSame(6, strlen($start->json('code')));
        $this->assertSame(64, strlen($start->json('token')));

        $checkinId = $start->json('checkin_session_id');
        $code = $start->json('code');
        $token = $start->json('token');

        $this->postJson('/api/checkin/start', [
            'assignment_id' => $assignmentId,
            'date' => $date,
            'session' => 'Regular',
            'ttl_minutes' => 15,
        ])->assertOk()
            ->assertJsonPath('resumed', true)
            ->assertJsonPath('checkin_session_id', $checkinId);

        $this->postJson('/api/checkin/update-duration', [
            'checkin_session_id' => $checkinId,
            'ttl_minutes' => 30,
        ])->assertOk()->assertJsonPath('ttl_minutes', 30);

        $this->actingAs($student)
            ->getJson('/api/checkin/session?token='.$token)
            ->assertOk()
            ->assertJsonPath('already_recorded', false)
            ->assertJsonPath('request', null);

        $submit = $this->postJson('/api/checkin/submit', [
            'code' => $code,
            'note' => 'Arrived from lab',
        ])->assertOk()
            ->assertJsonPath('status', 'Pending');

        $requestId = $submit->json('request_id');
        $this->assertNotNull($requestId);

        $this->getJson('/api/checkin/session?code='.$code)
            ->assertOk()
            ->assertJsonPath('request.status', 'Pending');

        $this->actingAs($admin);

        $requests = $this->getJson('/api/checkin/requests?checkin_session_id='.$checkinId)
            ->assertOk()
            ->assertJsonPath('summary.pending', 1)
            ->assertJsonPath('requests.0.student_code', 'G20-02')
            ->json();

        $this->assertSame('Present', $requests['requests'][0]['suggested_status']);

        $this->postJson('/api/checkin/decide', [
            'request_id' => $requestId,
            'decision' => 'approve',
            'status' => 'Present',
        ])->assertOk()
            ->assertJsonPath('status', 'Approved')
            ->assertJsonPath('created', 1);

        $this->postJson('/api/checkin/decide', [
            'request_id' => $requestId,
            'decision' => 'approve',
            'status' => 'Present',
        ])->assertOk()
            ->assertJsonPath('updated', false);

        $sheet = $this->getJson("/api/attendance/sheet?assignment_id={$assignmentId}&date={$date}&session=Regular")
            ->assertOk()
            ->json();

        $row = collect($sheet['students'])->firstWhere('student_code', 'G20-02');
        $this->assertSame('Present', $row['status']);
        $this->assertSame('P', DB::table('attendances')
            ->where('student_id', $row['student_id'])
            ->whereDate('attendance_date', $date)
            ->where('session', 'Regular')
            ->value('status'));

        $this->postJson('/api/checkin/close', ['checkin_session_id' => $checkinId])
            ->assertOk()
            ->assertJsonPath('closed', true);

        $this->actingAs($student)
            ->getJson('/api/checkin/session?code='.$code)
            ->assertStatus(422)
            ->assertJsonPath('code', 'CHECKIN_CLOSED');
    }

    public function test_approve_all_pending_checkin_requests(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $students = User::where('role', 'Student')->whereNotNull('student_id')->orderBy('id')->take(2)->get();
        $this->assertCount(2, $students);

        $date = now()->toDateString();
        $assignmentId = $this->assignmentId($admin);

        $start = $this->postJson('/api/checkin/start', [
            'assignment_id' => $assignmentId,
            'date' => $date,
            'session' => 'Regular',
            'ttl_minutes' => 15,
        ])->assertOk();

        $checkinId = $start->json('checkin_session_id');
        $code = $start->json('code');

        $requestIds = [];
        foreach ($students as $student) {
            $submit = $this->actingAs($student)->postJson('/api/checkin/submit', [
                'code' => $code,
            ])->assertOk()->assertJsonPath('status', 'Pending');
            $requestIds[] = $submit->json('request_id');
        }

        $this->actingAs($admin)->postJson('/api/checkin/approve-all', [
            'checkin_session_id' => $checkinId,
            'statuses' => [
                (string) $requestIds[0] => 'Present',
                (string) $requestIds[1] => 'Late',
            ],
        ])->assertOk()
            ->assertJsonPath('approved', 2)
            ->assertJsonPath('total', 2)
            ->assertJsonPath('summary.pending', 0)
            ->assertJsonPath('summary.approved', 2);

        $this->assertDatabaseHas('checkin_requests', ['id' => $requestIds[0], 'status' => 'Approved']);
        $this->assertDatabaseHas('checkin_requests', ['id' => $requestIds[1], 'status' => 'Approved']);

        $sheet = $this->getJson("/api/attendance/sheet?assignment_id={$assignmentId}&date={$date}&session=Regular")
            ->assertOk()
            ->json();

        $expected = ['Present', 'Late'];
        foreach ($students as $index => $student) {
            $row = collect($sheet['students'])->firstWhere('student_id', $student->student_id);
            $this->assertNotNull($row);
            $this->assertSame($expected[$index], $row['status']);
        }
    }

    public function test_evening_checkin_marks_late_after_grace_period(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $student = User::where('username', 'g20-02')->firstOrFail();
        $date = '2026-12-18';
        $assignmentId = $this->assignmentId($admin, Carbon::parse('2026-12-18 17:50:00', config('app.timezone')));

        $start = $this->postJson('/api/checkin/start', [
            'assignment_id' => $assignmentId,
            'date' => $date,
            'session' => 'Evening',
            'ttl_minutes' => 60,
        ])->assertOk();

        $checkinId = $start->json('checkin_session_id');
        $code = $start->json('code');

        $submit = $this->actingAs($student)->postJson('/api/checkin/submit', [
            'code' => $code,
            'note' => 'Evening lab',
        ])->assertOk()
            ->assertJsonPath('status', 'Pending')
            ->assertJsonPath('suggested_status', 'Late');

        $this->assertSame(20, $submit->json('late_minutes'));

        $this->actingAs($admin)->postJson('/api/checkin/decide', [
            'request_id' => $submit->json('request_id'),
            'decision' => 'approve',
            'status' => 'Late',
        ])->assertOk()
            ->assertJsonPath('status', 'Approved')
            ->assertJsonPath('late_minutes', 20);

        $sheet = $this->actingAs($admin)
            ->getJson("/api/attendance/sheet?assignment_id={$assignmentId}&date={$date}&session=Evening")
            ->assertOk()
            ->json();

        $row = collect($sheet['students'])->firstWhere('student_code', 'G20-02');
        $this->assertSame('Late', $row['status']);
        $this->assertSame(20, $row['late_minutes']);
        $this->assertSame('L', DB::table('attendances')
            ->where('student_id', $row['student_id'])
            ->whereDate('attendance_date', $date)
            ->where('session', 'Evening')
            ->value('status'));
    }
}
