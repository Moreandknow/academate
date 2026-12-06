<?php

namespace Tests\Feature;

use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('app', 'Academate');
    }

    public function test_user_can_register_login_access_profile_and_logout(): void
    {
        $registerResponse = $this->postJson('/api/v1/auth/register', [
            'name' => 'Jennifer Laurent',
            'nim' => '50423612',
            'study_program' => 'Sistem Informasi',
            'email' => 'jennifer.laurent@student.ac.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'timezone' => 'Asia/Jakarta',
        ]);

        $registerResponse->assertCreated()
            ->assertJsonPath('data.user.nim', '50423612')
            ->assertJsonPath('data.token_type', 'Bearer');

        $this->assertDatabaseHas('auth_logs', [
            'email' => 'jennifer.laurent@student.ac.id',
            'event' => 'login',
        ]);

        // Invalid login logs failed_login
        $this->postJson('/api/v1/auth/login', [
            'email' => 'jennifer.laurent@student.ac.id',
            'password' => 'wrong-password',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('auth_logs', [
            'email' => 'jennifer.laurent@student.ac.id',
            'event' => 'failed_login',
        ]);

        // Valid login
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'jennifer.laurent@student.ac.id',
            'password' => 'password123',
            'remember' => true,
        ]);

        $loginResponse->assertOk();
        $token = $loginResponse->json('data.token');

        // Profile fetch & update
        $this->withToken($token)
            ->getJson('/api/v1/user/profile')
            ->assertOk()
            ->assertJsonPath('data.email', 'jennifer.laurent@student.ac.id');

        $this->withToken($token)
            ->putJson('/api/v1/user/profile', [
                'study_program' => 'Teknik Informatika',
                'timezone' => 'Asia/Makassar',
            ])
            ->assertOk()
            ->assertJsonPath('data.study_program', 'Teknik Informatika')
            ->assertJsonPath('data.timezone', 'Asia/Makassar');

        // Logout
        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseHas('auth_logs', [
            'email' => 'jennifer.laurent@student.ac.id',
            'event' => 'logout',
        ]);
    }

    public function test_forgot_and_reset_password_flow(): void
    {
        $user = User::factory()->create([
            'email' => 'rizky@student.ac.id',
        ]);

        $forgotResponse = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ]);

        $forgotResponse->assertOk();
        $resetToken = $forgotResponse->json('data.reset_token');
        $this->assertNotEmpty($resetToken);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'token' => $resetToken,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertOk();

        $this->assertDatabaseHas('auth_logs', [
            'user_id' => $user->id,
            'event' => 'password_reset',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'newpassword123',
        ])->assertOk();
    }

    public function test_contextual_classroom_and_workspace_policies(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();

        $classroom = Classroom::create([
            'name' => 'Sistem Basis Data (3KA04)',
            'lecturer_name' => 'Dr. Hendra Wijaya, M.T.',
            'class_code' => 'BD-3KA04',
            'owner_id' => $owner->id,
        ]);

        // In SQLite test env, triggers don't run, so insert pivot explicitly if needed
        ClassMember::firstOrCreate(
            ['class_id' => $classroom->id, 'user_id' => $owner->id],
            ['role' => 'owner']
        );
        ClassMember::create([
            'class_id' => $classroom->id,
            'user_id' => $member->id,
            'role' => 'member',
        ]);

        $this->assertTrue($owner->can('update', $classroom));
        $this->assertTrue($owner->can('manageMembers', $classroom));
        $this->assertTrue($member->can('view', $classroom));
        $this->assertFalse($member->can('update', $classroom));
        $this->assertFalse($outsider->can('view', $classroom));

        $privateWorkspace = Workspace::create([
            'class_id' => $classroom->id,
            'created_by' => $member->id,
            'name' => 'Kelompok 6',
            'is_private' => true,
        ]);

        WorkspaceMember::firstOrCreate(
            ['workspace_id' => $privateWorkspace->id, 'user_id' => $member->id],
            ['role' => 'leader']
        );

        // Notice $member is 'member' in classroom, yet 'leader' in workspace!
        $this->assertTrue($member->can('update', $privateWorkspace));
        $this->assertTrue($member->can('manageMembers', $privateWorkspace));
        $this->assertFalse($owner->can('view', $privateWorkspace));
        $this->assertFalse($owner->can('viewKanban', $privateWorkspace));
    }
}
