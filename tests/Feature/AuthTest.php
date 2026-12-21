<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_succeeds_with_valid_credentials(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'username' => 'admin',
            'password' => 'Admin@123',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.role', 'Admin')
            ->assertJsonPath('user.username', 'admin');

        $this->assertAuthenticated();
    }

    public function test_login_is_case_insensitive_on_username(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'username' => 'ADMIN',
            'password' => 'Admin@123',
        ]);

        $response->assertOk()->assertJsonPath('user.username', 'admin');
    }

    public function test_login_succeeds_with_email(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'username' => 'Admin@University.edu',
            'password' => 'Admin@123',
        ]);

        $response->assertOk()->assertJsonPath('user.username', 'admin');
    }

    public function test_five_failed_attempts_lock_the_username(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'username' => 'Throttle.User',
                'password' => 'wrong-password',
            ])->assertStatus(401)->assertJsonPath('code', 'BAD_CREDENTIALS');
        }

        $this->postJson('/api/auth/login', [
            'username' => 'throttle.user',
            'password' => 'wrong-password',
        ])->assertStatus(429)->assertJsonPath('code', 'RATE_LIMITED');
    }

    public function test_deactivated_account_cannot_login(): void
    {
        $user = User::where('username', 'admin')->firstOrFail();
        $user->forceFill(['active' => false])->save();

        $this->postJson('/api/auth/login', [
            'username' => 'admin',
            'password' => 'Admin@123',
        ])->assertStatus(401);
    }

    public function test_change_password_invalidates_other_sessions(): void
    {
        $user = User::where('username', 'admin')->firstOrFail();

        DB::table('sessions')->insert([
            ['id' => 'other-session-1', 'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()],
            ['id' => 'other-session-2', 'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()],
        ]);

        $this->actingAs($user);

        $response = $this->postJson('/api/auth/change-password', [
            'current_password' => 'Admin@123',
            'new_password' => 'NewAdmin@123',
        ]);

        $response->assertOk()->assertJsonPath('changed', true);
        $this->assertDatabaseCount('sessions', 0);
        $this->assertTrue(Hash::check('NewAdmin@123', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_change_password_rejects_wrong_current_password(): void
    {
        $user = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($user);

        $this->postJson('/api/auth/change-password', [
            'current_password' => 'Wrong@123',
            'new_password' => 'NewAdmin@123',
        ])->assertStatus(422)->assertJsonPath('code', 'BAD_CREDENTIALS');
    }

    public function test_guests_are_redirected_to_login_with_intended_url(): void
    {
        $this->get('/attendance')->assertRedirect('/login');
        $this->get('/checkin/sample-token')->assertRedirect('/login');
    }

    public function test_students_are_redirected_away_from_staff_pages(): void
    {
        $student = User::where('username', 'g20-02')->firstOrFail();

        $this->actingAs($student)->get('/dashboard')->assertRedirect('/my-attendance');
        $this->actingAs($student)->get('/admin')->assertRedirect('/my-attendance');
        $this->actingAs($student)->get('/my-attendance')->assertOk();
    }
}
