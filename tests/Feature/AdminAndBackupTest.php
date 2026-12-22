<?php

namespace Tests\Feature;

use App\Models\Lecturer;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminAndBackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::where('username', 'admin')->firstOrFail());
    }

    public function test_major_crud_validation_and_deactivation(): void
    {
        $created = $this->postJson('/api/admin/majors', [
            'record' => ['code' => 'CS', 'name' => 'Computer Science', 'description' => 'Test major', 'active' => true],
        ])->assertOk()
            ->assertJsonPath('code', 'CS')
            ->assertJsonPath('active', true);

        $id = $created->json('id');

        $this->postJson('/api/admin/majors', [
            'record' => ['code' => 'cs', 'name' => 'Duplicate', 'active' => true],
        ])->assertStatus(422)->assertJsonPath('code', 'DUPLICATE');

        $this->putJson("/api/admin/majors/{$id}", [
            'record' => ['name' => 'Computer Science & IT'],
        ])->assertOk()
            ->assertJsonPath('name', 'Computer Science & IT')
            ->assertJsonPath('code', 'CS');

        $this->postJson("/api/admin/majors/{$id}/deactivate")
            ->assertOk()
            ->assertJsonPath('deactivated', true);

        $this->getJson("/api/admin/majors/{$id}")
            ->assertOk()
            ->assertJsonPath('active', false);

        $this->getJson('/api/admin/majors')
            ->assertOk()
            ->assertJsonFragment(['code' => 'CS', 'active' => false]);
    }

    public function test_user_crud_enforces_links_and_unique_usernames(): void
    {
        $lecturer = Lecturer::orderBy('id')->firstOrFail();

        $created = $this->postJson('/api/admin/users', [
            'record' => [
                'username' => 'temp.user',
                'role' => 'Lecturer',
                'lecturer_id' => $lecturer->id,
                'full_name' => 'Temp User',
                'password' => 'Pass@1234',
                'active' => true,
            ],
        ])->assertOk()
            ->assertJsonPath('username', 'temp.user')
            ->assertJsonPath('role', 'Lecturer');

        $userId = $created->json('id');

        $this->postJson('/api/admin/users', [
            'record' => [
                'username' => 'TEMP.USER',
                'role' => 'Admin',
                'full_name' => 'Duplicate',
                'password' => 'Pass@1234',
            ],
        ])->assertStatus(422)->assertJsonPath('code', 'DUPLICATE');

        $this->postJson('/api/admin/users', [
            'record' => [
                'username' => 'bad.user',
                'role' => 'Lecturer',
                'password' => 'Pass@1234',
            ],
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION');

        $this->postJson('/api/admin/users', [
            'record' => [
                'username' => 'short.pw',
                'role' => 'Admin',
                'password' => '123',
            ],
        ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION');

        $this->putJson("/api/admin/users/{$userId}", [
            'record' => [
                'username' => 'temp.user',
                'role' => 'Lecturer',
                'lecturer_id' => $lecturer->id,
                'full_name' => 'Temp User Updated',
                'password' => '',
                'active' => true,
            ],
        ])->assertOk()->assertJsonPath('full_name', 'Temp User Updated');

        $this->postJson("/api/admin/users/{$userId}/deactivate")
            ->assertOk()
            ->assertJsonPath('deactivated', true);

        $this->getJson("/api/admin/users/{$userId}")
            ->assertOk()
            ->assertJsonPath('active', false);
    }

    public function test_admin_can_create_assignment_and_related_entities(): void
    {
        $years = $this->getJson('/api/admin/academicYears')->assertOk()->json();
        $semesters = $this->getJson('/api/admin/semesters')->assertOk()->json();
        $classes = $this->getJson('/api/admin/classes')->assertOk()->json();
        $subjects = $this->getJson('/api/admin/subjects')->assertOk()->json();
        $lecturers = $this->getJson('/api/admin/lecturers')->assertOk()->json();
        $rooms = $this->getJson('/api/admin/rooms')->assertOk()->json();

        $payload = [
            'major_id' => $years[0]['major_id'],
            'academic_year_id' => $years[0]['id'],
            'semester_id' => $semesters[0]['id'],
            'class_id' => $classes[0]['id'],
            'subject_id' => $subjects[0]['id'],
            'lecturer_id' => $lecturers[0]['id'],
            'room_id' => $rooms[0]['id'],
            'day_of_week' => 'Saturday',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'active' => true,
        ];

        $this->postJson('/api/admin/subjectAssignments', ['record' => $payload])
            ->assertOk()
            ->assertJsonPath('active', true)
            ->assertJsonPath('room_id', $rooms[0]['id'])
            ->assertJsonPath('room_code', $rooms[0]['code'])
            ->assertJsonPath('day_of_week', 'Saturday')
            ->assertJsonPath('start_time', '08:00')
            ->assertJsonPath('end_time', '10:00');

        $this->postJson('/api/admin/subjectAssignments', ['record' => [...$payload, 'end_time' => '07:00']])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');

        $this->postJson('/api/admin/subjectAssignments', ['record' => [...$payload, 'start_time' => '08:30', 'end_time' => '09:30']])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');
    }

    public function test_room_crud_and_delete_guard(): void
    {
        $created = $this->postJson('/api/admin/rooms', [
            'record' => [
                'code' => 'D-404',
                'name' => 'Seminar Room',
                'building' => 'Building D',
                'floor' => '4',
                'capacity' => 60,
                'description' => 'Testing room',
                'active' => true,
            ],
        ])->assertOk()
            ->assertJsonPath('code', 'D-404')
            ->assertJsonPath('name', 'Seminar Room')
            ->assertJsonPath('capacity', 60)
            ->assertJsonPath('label', 'D-404 · Seminar Room');

        $id = $created->json('id');

        $this->postJson('/api/admin/rooms', [
            'record' => ['code' => 'd-404', 'active' => true],
        ])->assertStatus(422)->assertJsonPath('code', 'DUPLICATE');

        $this->putJson("/api/admin/rooms/{$id}", [
            'record' => [
                'code' => 'D-404',
                'name' => 'Updated Seminar Room',
                'building' => 'Building D',
                'floor' => '4',
                'capacity' => 50,
                'active' => true,
            ],
        ])->assertOk()
            ->assertJsonPath('name', 'Updated Seminar Room')
            ->assertJsonPath('capacity', 50);

        $this->deleteJson("/api/admin/rooms/{$id}")
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $assignedRoom = Room::where('code', 'A-201')->firstOrFail();
        $this->deleteJson("/api/admin/rooms/{$assignedRoom->id}")
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');
    }

    public function test_backup_info_run_and_download(): void
    {
        $this->getJson('/api/backup/info')
            ->assertOk()
            ->assertJsonPath('counts.students', 24);

        $run = $this->postJson('/api/backup/run')
            ->assertOk()
            ->assertJsonPath('tables', 16);

        $this->assertGreaterThan(20, $run->json('rows'));

        $id = $run->json('id');
        $path = storage_path('app'.DIRECTORY_SEPARATOR.'backups'.DIRECTORY_SEPARATOR.$run->json('filename'));
        $this->assertFileExists($path);

        $download = $this->get("/api/backup/download/{$id}");
        $download->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('content-disposition', ''));

        $json = json_decode(File::get($path), true);
        $this->assertSame('2.0.0', $json['meta']['version'] ?? null);
        $this->assertCount(24, $json['tables']['students'] ?? []);
        $this->assertArrayNotHasKey('sessions', $json['tables'] ?? []);

        File::delete($path);
    }
}
