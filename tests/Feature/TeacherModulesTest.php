<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Major;
use App\Models\MakeUpClass;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeacherModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', config('app.timezone')));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function lecturer(string $username): User
    {
        return User::where('username', $username)->where('role', 'Lecturer')->firstOrFail();
    }

    private function ownAssignment(User $lecturer): SubjectAssignment
    {
        return SubjectAssignment::where('lecturer_id', $lecturer->lecturer_id)
            ->where('active', true)
            ->firstOrFail();
    }

    private function createOtherClassAssignment(User $lecturer): SubjectAssignment
    {
        $major = Major::firstOrFail();
        $year = AcademicYear::where('major_id', $major->id)->firstOrFail();
        $semester = Semester::where('academic_year_id', $year->id)->firstOrFail();
        $subject = Subject::firstOrFail();

        $class = SchoolClass::create([
            'major_id' => $major->id,
            'academic_year_id' => $year->id,
            'name' => 'NE Year 2 - Group B',
            'description' => 'Second class for authorization tests',
            'active' => true,
        ]);

        return SubjectAssignment::create([
            'major_id' => $major->id,
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'lecturer_id' => $lecturer->lecturer_id,
            'active' => true,
        ]);
    }

    public function test_my_classes_is_lecturer_only_and_scoped_to_own_assignments(): void
    {
        $lecturer = $this->lecturer('kann.sambath');
        $other = $this->lecturer('thai.menghak');
        $ownAssignment = $this->ownAssignment($lecturer);
        $otherAssignment = $this->createOtherClassAssignment($other);

        $student = User::where('username', 'g20-02')->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($student)->get('/my-classes')->assertRedirect(route('my-attendance'));
        $this->actingAs($admin)->get('/my-classes')->assertRedirect(route('dashboard'));
        $this->actingAs($student)->getJson('/api/my-classes')->assertForbidden();
        $this->actingAs($admin)->getJson('/api/my-classes')->assertForbidden();

        $this->actingAs($lecturer)->get('/my-classes')->assertOk();

        $classes = $this->getJson('/api/my-classes')->assertOk()->json();
        $this->assertCount(1, $classes);
        $this->assertSame('NE Year 3 - Group A', $classes[0]['name']);
        $this->assertSame(24, $classes[0]['student_count']);
        $this->assertCount(1, $classes[0]['subjects']);
        $this->assertSame($ownAssignment->id, $classes[0]['subjects'][0]['assignment_id']);
        $this->assertSame('A-201', $classes[0]['subjects'][0]['room']);
        $this->assertSame('A-201 · Lecture Room 1', $classes[0]['subjects'][0]['room_label']);
        $this->assertSame('Monday', $classes[0]['subjects'][0]['day_of_week']);
        $this->assertSame('08:00', $classes[0]['subjects'][0]['start_time']);
        $this->assertSame('10:00', $classes[0]['subjects'][0]['end_time']);

        $detail = $this->getJson('/api/my-classes/'.$classes[0]['class_id'])->assertOk()->json();
        $this->assertSame('NE Year 3 - Group A', $detail['class']['name']);
        $this->assertCount(24, $detail['students']);
        $this->assertCount(1, $detail['assignments']);
        $this->assertSame($ownAssignment->id, $detail['assignments'][0]['assignment_id']);
        $this->assertSame('A-201', $detail['assignments'][0]['room']);
        $this->assertSame('Monday', $detail['assignments'][0]['day_of_week']);
        $this->assertSame('08:00', $detail['assignments'][0]['start_time']);
        $this->assertSame('10:00', $detail['assignments'][0]['end_time']);

        $this->getJson('/api/my-classes/'.$otherAssignment->class_id)->assertForbidden();
        $this->getJson('/api/my-classes/999999')->assertForbidden();

        $this->actingAs($student)->get('/make-up-classes')->assertRedirect(route('my-attendance'));
        $this->actingAs($lecturer)->get('/make-up-classes')->assertOk();
        $this->actingAs($admin)->get('/make-up-classes')->assertOk();
    }

    public function test_make_up_class_request_validation_scoping_and_admin_decision(): void
    {
        $lecturer = $this->lecturer('kann.sambath');
        $other = $this->lecturer('thai.menghak');
        $admin = User::where('username', 'admin')->firstOrFail();
        $student = User::where('username', 'g20-02')->firstOrFail();
        $ownAssignment = $this->ownAssignment($lecturer);
        $otherAssignment = $this->createOtherClassAssignment($other);

        $payload = [
            'assignment_id' => $ownAssignment->id,
            'proposed_date' => '2026-12-24',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'reason' => 'Rescheduled from public holiday',
        ];

        $this->actingAs($student)->postJson('/api/makeup-classes', $payload)->assertForbidden();
        $this->actingAs($admin)->postJson('/api/makeup-classes', $payload)->assertForbidden();
        $this->actingAs($lecturer)
            ->postJson('/api/makeup-classes', [...$payload, 'assignment_id' => $otherAssignment->id])
            ->assertForbidden();

        $this->actingAs($lecturer)
            ->postJson('/api/makeup-classes', [...$payload, 'proposed_date' => '2026-12-20'])
            ->assertStatus(422);
        $this->actingAs($lecturer)
            ->postJson('/api/makeup-classes', [...$payload, 'end_time' => '08:00'])
            ->assertStatus(422);
        $this->actingAs($lecturer)
            ->postJson('/api/makeup-classes', [...$payload, 'reason' => '   '])
            ->assertStatus(422);
        $this->actingAs($lecturer)
            ->postJson('/api/makeup-classes', [...$payload, 'proposed_date' => '2026-02-31'])
            ->assertStatus(422);
        $this->actingAs($lecturer)
            ->postJson('/api/makeup-classes', [...$payload, 'proposed_date' => '2026-12-28', 'start_time' => '09:00', 'end_time' => '11:00'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');

        $created = $this->actingAs($lecturer)->postJson('/api/makeup-classes', $payload)
            ->assertOk()
            ->assertJsonPath('status', 'Pending')
            ->assertJsonPath('session', 'Make-up 09:00-11:00')
            ->assertJsonPath('class_name', 'NE Year 3 - Group A')
            ->assertJsonPath('subject_code', 'NE301')
            ->assertJsonPath('room', 'A-201');
        $id = $created->json('id');

        $this->actingAs($lecturer)
            ->postJson('/api/makeup-classes', [...$payload, 'start_time' => '10:30', 'end_time' => '12:00'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');

        $adjacent = $this->actingAs($lecturer)
            ->postJson('/api/makeup-classes', [...$payload, 'start_time' => '11:00', 'end_time' => '12:00'])
            ->assertOk();
        $adjacentId = $adjacent->json('id');

        $otherCreated = $this->actingAs($other)->postJson('/api/makeup-classes', [
            'assignment_id' => $otherAssignment->id,
            'proposed_date' => '2026-12-24',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'reason' => 'Lab catch-up',
        ])->assertOk();
        $otherId = $otherCreated->json('id');

        $ownList = $this->actingAs($lecturer)->getJson('/api/makeup-classes')->assertOk()->json();
        $this->assertCount(2, $ownList);
        $this->assertTrue(collect($ownList)->every(fn ($row) => $row['lecturer_id'] === $lecturer->lecturer_id));
        $this->assertFalse(collect($ownList)->contains('id', $otherId));

        $adminList = $this->actingAs($admin)->getJson('/api/makeup-classes')->assertOk()->json();
        $this->assertTrue(collect($adminList)->contains('id', $id));
        $this->assertTrue(collect($adminList)->contains('id', $otherId));

        $this->actingAs($lecturer)
            ->postJson("/api/makeup-classes/{$id}/decide", ['decision' => 'approve'])
            ->assertForbidden();
        $this->actingAs($admin)
            ->postJson("/api/makeup-classes/{$id}/decide", ['decision' => 'maybe'])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson("/api/makeup-classes/{$id}/decide", ['decision' => 'approve', 'note' => 'Room booked'])
            ->assertOk()
            ->assertJsonPath('updated', true)
            ->assertJsonPath('request.status', 'Approved')
            ->assertJsonPath('request.decision_note', 'Room booked')
            ->assertJsonPath('request.decided_by', $admin->id);

        $this->actingAs($admin)
            ->postJson("/api/makeup-classes/{$id}/decide", ['decision' => 'reject'])
            ->assertOk()
            ->assertJsonPath('updated', false)
            ->assertJsonPath('request.status', 'Approved');

        $this->actingAs($admin)
            ->postJson("/api/makeup-classes/{$otherId}/decide", ['decision' => 'reject', 'note' => 'Not needed'])
            ->assertOk()
            ->assertJsonPath('request.status', 'Rejected');

        $approvedList = $this->actingAs($admin)->getJson('/api/makeup-classes?status=Approved')->assertOk()->json();
        $this->assertCount(1, $approvedList);
        $this->assertSame($id, $approvedList[0]['id']);

        $statuses = collect($this->actingAs($lecturer)->getJson('/api/makeup-classes')->assertOk()->json())
            ->pluck('status', 'id');
        $this->assertSame('Approved', $statuses[$id]);
        $this->assertSame('Pending', $statuses[$adjacentId]);
    }

    public function test_make_up_class_listing_distinguishes_upcoming_and_past_requests(): void
    {
        $lecturer = $this->lecturer('kann.sambath');
        $assignment = $this->ownAssignment($lecturer);

        $past = MakeUpClass::create([
            'assignment_id' => $assignment->id,
            'lecturer_id' => $assignment->lecturer_id,
            'class_id' => $assignment->class_id,
            'subject_id' => $assignment->subject_id,
            'proposed_date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'reason' => 'Past session',
            'status' => 'Approved',
        ]);

        $upcoming = MakeUpClass::create([
            'assignment_id' => $assignment->id,
            'lecturer_id' => $assignment->lecturer_id,
            'class_id' => $assignment->class_id,
            'subject_id' => $assignment->subject_id,
            'proposed_date' => '2026-12-24',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'reason' => 'Upcoming session',
            'status' => 'Pending',
        ]);

        $rows = collect($this->actingAs($lecturer)->getJson('/api/makeup-classes')->assertOk()->json())
            ->keyBy('id');

        $this->assertFalse($rows[$past->id]['is_upcoming']);
        $this->assertTrue($rows[$upcoming->id]['is_upcoming']);
    }

    public function test_make_up_class_room_selection_and_room_conflict(): void
    {
        $lecturer = $this->lecturer('kann.sambath');
        $other = $this->lecturer('thai.menghak');
        $ownAssignment = $this->ownAssignment($lecturer);
        $otherAssignment = $this->createOtherClassAssignment($other);

        $rooms = $this->actingAs($lecturer)->getJson('/api/rooms')->assertOk()->json();
        $b101 = collect($rooms)->firstWhere('code', 'B-101');
        $this->assertNotNull($b101);
        $this->assertSame('B-101 · Lecture Room 3', $b101['label']);

        $this->actingAs($lecturer)->postJson('/api/makeup-classes', [
            'assignment_id' => $ownAssignment->id,
            'room_id' => 999999,
            'proposed_date' => '2026-12-24',
            'start_time' => '13:00',
            'end_time' => '15:00',
            'reason' => 'Invalid room test',
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION');

        $created = $this->actingAs($lecturer)->postJson('/api/makeup-classes', [
            'assignment_id' => $ownAssignment->id,
            'room_id' => $b101['id'],
            'proposed_date' => '2026-12-24',
            'start_time' => '13:00',
            'end_time' => '15:00',
            'reason' => 'Room override test',
        ])->assertOk()
            ->assertJsonPath('room_id', $b101['id'])
            ->assertJsonPath('room', 'B-101')
            ->assertJsonPath('room_label', 'B-101 · Lecture Room 3');

        $this->assertDatabaseHas('make_up_classes', [
            'id' => $created->json('id'),
            'room_id' => $b101['id'],
        ]);

        $this->actingAs($other)->postJson('/api/makeup-classes', [
            'assignment_id' => $otherAssignment->id,
            'room_id' => $b101['id'],
            'proposed_date' => '2026-12-24',
            'start_time' => '13:30',
            'end_time' => '14:30',
            'reason' => 'Room conflict test',
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION');
    }

    public function test_make_up_class_availability_suggests_classes_and_rooms(): void
    {
        $lecturer = $this->lecturer('kann.sambath');
        $admin = User::where('username', 'admin')->firstOrFail();
        $student = User::where('username', 'g20-02')->firstOrFail();
        $ownAssignment = $this->ownAssignment($lecturer);
        $secondAssignment = $this->createOtherClassAssignment($lecturer);

        $this->actingAs($admin)
            ->getJson('/api/makeup-classes/availability?date=2026-12-24&start_time=13:00&end_time=15:00')
            ->assertForbidden();
        $this->actingAs($student)
            ->getJson('/api/makeup-classes/availability?date=2026-12-24&start_time=13:00&end_time=15:00')
            ->assertForbidden();
        $this->actingAs($lecturer)
            ->getJson('/api/makeup-classes/availability?date=2026-12-20&start_time=13:00&end_time=15:00')
            ->assertStatus(422);
        $this->actingAs($lecturer)
            ->getJson('/api/makeup-classes/availability?date=2026-12-24&start_time=15:00&end_time=13:00')
            ->assertStatus(422);

        $free = $this->actingAs($lecturer)
            ->getJson('/api/makeup-classes/availability?date=2026-12-24&start_time=13:00&end_time=15:00')
            ->assertOk()
            ->json();
        $this->assertSame('Thursday', $free['day_of_week']);
        $this->assertCount(2, $free['assignments']);
        $this->assertTrue(collect($free['assignments'])->every(fn ($a) => $a['available'] === true));
        $this->assertTrue(collect($free['rooms'])->every(fn ($r) => $r['available'] === true));

        // Monday 10:30-11:30: regular class NE302 occupies the shared class and room A-202.
        $monday = $this->actingAs($lecturer)
            ->getJson('/api/makeup-classes/availability?date=2026-12-28&start_time=10:30&end_time=11:30')
            ->assertOk()
            ->json();
        $byAssignment = collect($monday['assignments'])->keyBy('assignment_id');
        $this->assertFalse($byAssignment[$ownAssignment->id]['available']);
        $this->assertTrue($byAssignment[$secondAssignment->id]['available']);
        $this->assertSame($secondAssignment->id, $monday['assignments'][0]['assignment_id']);

        $mondayRooms = collect($monday['rooms'])->keyBy('code');
        $this->assertFalse($mondayRooms['A-202']['available']);
        $this->assertTrue($mondayRooms['B-101']['available']);

        $b101 = collect($free['rooms'])->firstWhere('code', 'B-101');
        $this->actingAs($lecturer)->postJson('/api/makeup-classes', [
            'assignment_id' => $ownAssignment->id,
            'room_id' => $b101['id'],
            'proposed_date' => '2026-12-24',
            'start_time' => '13:00',
            'end_time' => '15:00',
            'reason' => 'Availability conflict setup',
        ])->assertOk();

        $blocked = $this->actingAs($lecturer)
            ->getJson('/api/makeup-classes/availability?date=2026-12-24&start_time=13:30&end_time=14:30')
            ->assertOk()
            ->json();
        $this->assertTrue(collect($blocked['assignments'])->every(fn ($a) => $a['available'] === false));
        $this->assertFalse(collect($blocked['rooms'])->firstWhere('code', 'B-101')['available']);
        $this->assertTrue(collect($blocked['rooms'])->firstWhere('code', 'A-201')['available']);
    }

    public function test_approved_make_up_class_records_attendance_through_existing_flow(): void
    {
        $lecturer = $this->lecturer('kann.sambath');
        $other = $this->lecturer('thai.menghak');
        $admin = User::where('username', 'admin')->firstOrFail();
        $assignment = $this->ownAssignment($lecturer);
        $otherAssignment = $this->createOtherClassAssignment($other);
        $date = '2026-12-24';
        $session = 'Make-up 13:00-15:00';

        $created = $this->actingAs($lecturer)->postJson('/api/makeup-classes', [
            'assignment_id' => $assignment->id,
            'proposed_date' => $date,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'reason' => 'Make-up lab',
        ])->assertOk();
        $makeupId = $created->json('id');

        $sheet = $this->actingAs($lecturer)
            ->getJson('/api/attendance/sheet?assignment_id='.$assignment->id.'&date='.$date.'&session='.urlencode($session))
            ->assertOk()
            ->assertJsonPath('session', $session)
            ->json();
        $this->assertCount(24, $sheet['students']);
        $first = $sheet['students'][0]['student_id'];
        $second = $sheet['students'][1]['student_id'];

        $payload = [
            'assignment_id' => $assignment->id,
            'date' => $date,
            'session' => $session,
            'makeup_class_id' => $makeupId,
            'records' => [
                ['student_id' => $first, 'status' => 'Present', 'notes' => ''],
                ['student_id' => $second, 'status' => 'Late', 'notes' => '5 min late'],
            ],
        ];

        $this->actingAs($lecturer)->postJson('/api/attendance/save', $payload)
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');

        $this->actingAs($admin)
            ->postJson("/api/makeup-classes/{$makeupId}/decide", ['decision' => 'approve'])
            ->assertOk();

        $this->actingAs($lecturer)
            ->postJson('/api/attendance/save', [...$payload, 'date' => '2026-12-25'])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson('/api/attendance/save', [...$payload, 'assignment_id' => $otherAssignment->id])
            ->assertStatus(422);

        $this->actingAs($other)->postJson('/api/attendance/save', $payload)->assertForbidden();

        $saved = $this->actingAs($lecturer)
            ->postJson('/api/attendance/save', [...$payload, 'session' => 'Regular'])
            ->assertOk()
            ->assertJsonPath('session', $session)
            ->assertJsonPath('created', 2)
            ->assertJsonPath('updated', 0);
        $this->assertSame($date, $saved->json('date'));

        $this->assertSame(2, DB::table('attendances')->where('makeup_class_id', $makeupId)->count());
        $row = DB::table('attendances')
            ->where('makeup_class_id', $makeupId)
            ->where('student_id', $first)
            ->first();
        $this->assertSame('P', $row->status);
        $this->assertSame($session, $row->session);
        $this->assertSame($date, substr((string) $row->attendance_date, 0, 10));

        $makeupSheet = $this->actingAs($lecturer)
            ->getJson('/api/attendance/sheet?assignment_id='.$assignment->id.'&date='.$date.'&session='.urlencode($session))
            ->assertOk()
            ->assertJsonPath('summary.present', 1)
            ->assertJsonPath('summary.late', 1)
            ->json();
        $firstRow = collect($makeupSheet['students'])->firstWhere('student_id', $first);
        $this->assertSame('Present', $firstRow['status']);

        $history = $this->actingAs($lecturer)->getJson('/api/attendance/history?all=true')->assertOk()->json();
        $record = collect($history['records'])->firstWhere('student_id', $first);
        $this->assertSame($makeupId, $record['makeup_class_id']);
        $this->assertSame($session, $record['session']);
    }
}
