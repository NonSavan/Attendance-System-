<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\SubjectAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudyShiftTest extends TestCase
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

    private function classId(string $name): int
    {
        return SchoolClass::where('name', $name)->firstOrFail()->id;
    }

    public function test_admin_can_configure_class_study_shift_with_validation(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $classes = $this->actingAs($admin)->getJson('/api/admin/classes')->assertOk()->json();
        $groupA = collect($classes)->firstWhere('name', 'NE Year 3 - Group A');
        $this->assertNotNull($groupA);
        $this->assertSame('Morning', $groupA['study_shift']);
        $this->assertSame('Morning', $groupA['shift_label']);

        $this->actingAs($admin)->postJson('/api/admin/classes', [
            'record' => [
                'major_id' => $groupA['major_id'],
                'academic_year_id' => $groupA['academic_year_id'],
                'name' => 'Invalid Shift Class',
                'study_shift' => 'Midnight',
                'active' => true,
            ],
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION');

        $created = $this->actingAs($admin)->postJson('/api/admin/classes', [
            'record' => [
                'major_id' => $groupA['major_id'],
                'academic_year_id' => $groupA['academic_year_id'],
                'name' => 'Night Group',
                'study_shift' => 'Evening',
                'active' => true,
            ],
        ])->assertOk()
            ->assertJsonPath('study_shift', 'Evening')
            ->assertJsonPath('shift_label', 'Night');

        $defaulted = $this->actingAs($admin)->postJson('/api/admin/classes', [
            'record' => [
                'major_id' => $groupA['major_id'],
                'academic_year_id' => $groupA['academic_year_id'],
                'name' => 'Default Shift Group',
                'active' => true,
            ],
        ])->assertOk()
            ->assertJsonPath('study_shift', 'Morning');

        $this->actingAs($admin)->putJson('/api/admin/classes/'.$created->json('id'), [
            'record' => [
                'major_id' => $groupA['major_id'],
                'academic_year_id' => $groupA['academic_year_id'],
                'name' => 'Night Group',
                'study_shift' => 'Afternoon',
                'active' => true,
            ],
        ])->assertOk()
            ->assertJsonPath('study_shift', 'Afternoon')
            ->assertJsonPath('shift_label', 'Afternoon');

        $this->assertDatabaseHas('classes', [
            'id' => $defaulted->json('id'),
            'study_shift' => 'Morning',
        ]);
    }

    public function test_lecturer_notes_auto_select_times_from_study_class_and_night_is_1730_to_2030(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $lecturer = $this->lecturer('kann.sambath');
        $assignment = SubjectAssignment::where('lecturer_id', $lecturer->lecturer_id)->firstOrFail();

        $morningAssignments = $this->actingAs($lecturer)->getJson('/api/assignments')->assertOk()->json();
        $morning = collect($morningAssignments)->firstWhere('assignment_id', $assignment->id);
        $this->assertSame('Morning', $morning['study_shift']);
        $this->assertSame('Morning', $morning['shift_label']);

        $this->actingAs($lecturer)->postJson('/api/teaching-notes', [
            'assignment_id' => $assignment->id,
            'note_date' => '2026-12-22',
            'topic' => 'Morning schedule defaults',
            'lesson_points' => 'Uses the regular class schedule',
        ])->assertOk()
            ->assertJsonPath('start_time', '08:00')
            ->assertJsonPath('end_time', '10:00')
            ->assertJsonPath('study_shift', 'Morning')
            ->assertJsonPath('shift_label', 'Morning');

        $this->actingAs($admin)->putJson('/api/admin/classes/'.$assignment->class_id, [
            'record' => [
                'major_id' => $assignment->major_id,
                'academic_year_id' => $assignment->academic_year_id,
                'name' => 'NE Year 3 - Group A',
                'study_shift' => 'Evening',
                'active' => true,
            ],
        ])->assertOk();

        $eveningAssignments = $this->actingAs($lecturer)->getJson('/api/assignments')->assertOk()->json();
        $evening = collect($eveningAssignments)->firstWhere('assignment_id', $assignment->id);
        $this->assertSame('Evening', $evening['study_shift']);
        $this->assertSame('Night', $evening['shift_label']);
        $this->assertSame('17:30', $evening['shift_start_time']);
        $this->assertSame('20:30', $evening['shift_end_time']);

        $myClasses = $this->actingAs($lecturer)->getJson('/api/my-classes')->assertOk()->json();
        $this->assertSame('Evening', $myClasses[0]['study_shift']);
        $this->assertSame('Night', $myClasses[0]['shift_label']);

        $this->actingAs($lecturer)->postJson('/api/teaching-notes', [
            'assignment_id' => $assignment->id,
            'note_date' => '2026-12-22',
            'topic' => 'Night class defaults',
            'lesson_points' => 'Uses the night class window',
        ])->assertOk()
            ->assertJsonPath('start_time', '17:30')
            ->assertJsonPath('end_time', '20:30')
            ->assertJsonPath('study_shift', 'Evening')
            ->assertJsonPath('shift_label', 'Night');
    }

    public function test_attendance_session_defaults_to_the_students_study_class(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $lecturer = $this->lecturer('kann.sambath');
        $assignment = SubjectAssignment::where('lecturer_id', $lecturer->lecturer_id)->firstOrFail();

        $morningSheet = $this->actingAs($lecturer)
            ->getJson('/api/attendance/sheet?assignment_id='.$assignment->id.'&date=2026-12-22')
            ->assertOk()
            ->assertJsonPath('session', 'Morning')
            ->json();
        $studentId = $morningSheet['students'][0]['student_id'];

        $this->actingAs($lecturer)->postJson('/api/attendance/save', [
            'assignment_id' => $assignment->id,
            'date' => '2026-12-22',
            'records' => [
                ['student_id' => $studentId, 'status' => 'Present', 'notes' => ''],
            ],
        ])->assertOk()
            ->assertJsonPath('session', 'Morning');

        $this->assertSame(1, DB::table('attendances')
            ->where('student_id', $studentId)
            ->where('session', 'Morning')
            ->count());

        $this->actingAs($admin)->putJson('/api/admin/classes/'.$assignment->class_id, [
            'record' => [
                'major_id' => $assignment->major_id,
                'academic_year_id' => $assignment->academic_year_id,
                'name' => 'NE Year 3 - Group A',
                'study_shift' => 'Evening',
                'active' => true,
            ],
        ])->assertOk();

        $eveningSheet = $this->actingAs($lecturer)
            ->getJson('/api/attendance/sheet?assignment_id='.$assignment->id.'&date=2026-12-23')
            ->assertOk()
            ->assertJsonPath('session', 'Evening')
            ->json();
        $eveningStudentId = $eveningSheet['students'][0]['student_id'];

        $this->actingAs($lecturer)->postJson('/api/attendance/save', [
            'assignment_id' => $assignment->id,
            'date' => '2026-12-23',
            'records' => [
                ['student_id' => $eveningStudentId, 'status' => 'Present', 'notes' => ''],
            ],
        ])->assertOk()
            ->assertJsonPath('session', 'Evening');

        $this->assertSame(1, DB::table('attendances')
            ->where('student_id', $eveningStudentId)
            ->where('session', 'Evening')
            ->count());
    }
}
