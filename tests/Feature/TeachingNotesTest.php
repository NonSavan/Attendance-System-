<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Major;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\TeachingNote;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeachingNotesTest extends TestCase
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
            'description' => 'Second class for teaching note tests',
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

    public function test_lecturer_can_create_list_update_and_delete_own_teaching_notes(): void
    {
        $lecturer = $this->lecturer('kann.sambath');
        $other = $this->lecturer('thai.menghak');
        $admin = User::where('username', 'admin')->firstOrFail();
        $student = User::where('username', 'g20-02')->firstOrFail();
        $assignment = $this->ownAssignment($lecturer);
        $otherAssignment = $this->createOtherClassAssignment($other);

        $this->actingAs($student)->get('/teaching-notes')->assertRedirect(route('my-attendance'));
        $this->actingAs($admin)->get('/teaching-notes')->assertRedirect(route('dashboard'));
        $this->actingAs($lecturer)->get('/teaching-notes')->assertOk();
        $this->actingAs($student)->getJson('/api/teaching-notes')->assertForbidden();
        $this->actingAs($admin)->getJson('/api/teaching-notes')->assertForbidden();

        $payload = [
            'assignment_id' => $assignment->id,
            'note_date' => '2026-12-22',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'topic' => 'Static routing and default routes',
            'lesson_points' => "Routing table basics\nStatic route configuration\nDefault route lab",
            'notes' => 'Students should finish the lab worksheet before next class.',
        ];

        $this->actingAs($admin)->postJson('/api/teaching-notes', $payload)->assertForbidden();
        $this->actingAs($student)->postJson('/api/teaching-notes', $payload)->assertForbidden();
        $this->actingAs($lecturer)
            ->postJson('/api/teaching-notes', [...$payload, 'assignment_id' => $otherAssignment->id])
            ->assertForbidden();
        $this->actingAs($lecturer)
            ->postJson('/api/teaching-notes', [...$payload, 'topic' => '   '])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');
        $this->actingAs($lecturer)
            ->postJson('/api/teaching-notes', [...$payload, 'lesson_points' => ''])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');
        $this->actingAs($lecturer)
            ->postJson('/api/teaching-notes', [...$payload, 'end_time' => '07:00'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');
        $this->actingAs($lecturer)
            ->postJson('/api/teaching-notes', [...$payload, 'note_date' => '2026-02-31'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');

        $created = $this->actingAs($lecturer)
            ->postJson('/api/teaching-notes', $payload)
            ->assertOk()
            ->assertJsonPath('class_name', 'NE Year 3 - Group A')
            ->assertJsonPath('subject_code', 'NE301')
            ->assertJsonPath('room', 'A-201')
            ->assertJsonPath('lecturer_id', $lecturer->lecturer_id)
            ->assertJsonPath('note_date', '2026-12-22')
            ->assertJsonPath('start_time', '08:00')
            ->assertJsonPath('end_time', '10:00')
            ->assertJsonPath('topic', 'Static routing and default routes')
            ->assertJsonPath('lesson_points', $payload['lesson_points'])
            ->assertJsonPath('notes', $payload['notes']);
        $noteId = $created->json('id');

        $own = $this->actingAs($lecturer)->getJson('/api/teaching-notes')->assertOk()->json();
        $this->assertCount(1, $own);
        $this->assertSame($noteId, $own[0]['id']);

        $otherList = $this->actingAs($other)->getJson('/api/teaching-notes')->assertOk()->json();
        $this->assertCount(0, $otherList);

        $this->actingAs($admin)->getJson('/api/teaching-notes')->assertForbidden();

        $filtered = $this->actingAs($lecturer)
            ->getJson('/api/teaching-notes?search=default+route&date_from=2026-12-01&date_to=2026-12-31')
            ->assertOk()
            ->json();
        $this->assertCount(1, $filtered);

        $excluded = $this->actingAs($lecturer)
            ->getJson('/api/teaching-notes?date_from=2026-12-23')
            ->assertOk()
            ->json();
        $this->assertCount(0, $excluded);

        $updated = $this->actingAs($lecturer)
            ->putJson("/api/teaching-notes/{$noteId}", [
                'assignment_id' => $assignment->id,
                'note_date' => '2026-12-22',
                'start_time' => '08:00',
                'end_time' => '10:00',
                'topic' => 'Static routing (updated)',
                'lesson_points' => 'Updated lesson points',
                'notes' => '',
            ])
            ->assertOk()
            ->assertJsonPath('topic', 'Static routing (updated)')
            ->assertJsonPath('lesson_points', 'Updated lesson points')
            ->assertJsonPath('notes', '')
            ->assertJsonPath('updated_by', $lecturer->id);

        $this->assertSame($noteId, $updated->json('id'));

        $this->actingAs($other)
            ->putJson("/api/teaching-notes/{$noteId}", [
                'assignment_id' => $otherAssignment->id,
                'topic' => 'Hijack',
                'lesson_points' => 'Should not save',
            ])
            ->assertForbidden();
        $this->actingAs($other)
            ->deleteJson("/api/teaching-notes/{$noteId}")
            ->assertForbidden();

        $this->actingAs($lecturer)
            ->deleteJson("/api/teaching-notes/{$noteId}")
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('teaching_notes', ['id' => $noteId]);
    }

    public function test_teaching_notes_are_lecturer_only_and_scoped_to_own_notes(): void
    {
        $kann = $this->lecturer('kann.sambath');
        $thai = $this->lecturer('thai.menghak');
        $admin = User::where('username', 'admin')->firstOrFail();
        $kannAssignment = $this->ownAssignment($kann);
        $thaiAssignment = $this->ownAssignment($thai);

        $kannNote = $this->actingAs($kann)->postJson('/api/teaching-notes', [
            'assignment_id' => $kannAssignment->id,
            'note_date' => '2026-12-22',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'topic' => 'OSI model review',
            'lesson_points' => 'Layers and encapsulation',
        ])->assertOk();

        $thaiNote = $this->actingAs($thai)->postJson('/api/teaching-notes', [
            'assignment_id' => $thaiAssignment->id,
            'note_date' => '2026-12-21',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'topic' => 'Fiber splicing',
            'lesson_points' => 'Fusion splicing and testing',
        ])->assertOk();

        $this->actingAs($admin)->get('/teaching-notes')->assertRedirect(route('dashboard'));
        $this->actingAs($admin)->getJson('/api/teaching-notes')->assertForbidden();
        $this->actingAs($admin)
            ->getJson('/api/teaching-notes?lecturer_id='.$thai->lecturer_id)
            ->assertForbidden();

        $onlyThai = $this->actingAs($thai)->getJson('/api/teaching-notes')->assertOk()->json();
        $this->assertCount(1, $onlyThai);
        $this->assertSame($thaiNote->json('id'), $onlyThai[0]['id']);

        $lecturerCannotWiden = $this->actingAs($kann)
            ->getJson('/api/teaching-notes?lecturer_id='.$thai->lecturer_id)
            ->assertOk()
            ->json();
        $this->assertCount(1, $lecturerCannotWiden);
        $this->assertSame($kannNote->json('id'), $lecturerCannotWiden[0]['id']);

        $this->assertSame(2, TeachingNote::count());
    }
}
