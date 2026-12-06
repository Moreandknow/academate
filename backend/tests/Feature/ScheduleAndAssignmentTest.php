<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Models\WorkspaceTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScheduleAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_creation_calendar_agenda_and_authorization(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();

        $classRes = $this->actingAs($owner)->postJson('/api/v1/classrooms', [
            'name' => 'Sistem Basis Data (3KA04)',
            'lecturer_name' => 'Dr. Hendra Wijaya, M.T.',
            'default_location' => 'Ruang E422',
            'class_code' => 'BD-3KA04',
        ]);
        $classId = $classRes->json('data.id');

        $this->actingAs($member)
            ->postJson('/api/v1/classrooms/join', ['class_code' => 'BD-3KA04'])
            ->assertOk();

        $startTime = now()->addDays(2)->setTime(8, 0)->toIso8601String();
        $endTime = now()->addDays(2)->setTime(10, 0)->toIso8601String();

        $schedRes = $this->actingAs($owner)->post('/api/v1/schedules', [
            'class_id' => $classId,
            'title' => 'UTS Sistem Basis Data',
            'category' => 'ujian',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'remind_before_minutes' => 30,
            'files' => [UploadedFile::fake()->create('Kisi_UTS.pdf', 512, 'application/pdf')],
            'links' => [['title' => 'Ruang Zoom', 'external_url' => 'https://zoom.us/j/12345']],
        ], ['Accept' => 'application/json']);

        $schedRes->assertCreated()
            ->assertJsonPath('data.category', 'ujian')
            ->assertJsonCount(2, 'data.attachments');

        $scheduleId = $schedRes->json('data.id');

        // Reminders created for both owner and member
        $this->assertDatabaseHas('reminders', [
            'user_id' => $member->id,
            'remindable_type' => 'Schedule',
            'remindable_id' => $scheduleId,
            'reminder_label' => 'H-30m',
        ]);

        // Calendar & exam_week agenda
        $this->actingAs($member)
            ->getJson('/api/v1/schedules/calendar?month='.now()->addDays(2)->format('Y-m'))
            ->assertOk()
            ->assertJsonCount(1, 'data.items');

        $this->actingAs($member)
            ->getJson('/api/v1/schedules/agenda?range=exam_week')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Member cannot update/delete owner's schedule; outsider cannot view
        $this->actingAs($member)
            ->putJson("/api/v1/schedules/{$scheduleId}", ['title' => 'Changed'])
            ->assertForbidden();

        $this->actingAs($outsider)
            ->getJson("/api/v1/schedules/{$scheduleId}")
            ->assertForbidden();

        // Owner deletes schedule -> removes attachments & reminders
        $this->actingAs($owner)
            ->deleteJson("/api/v1/schedules/{$scheduleId}")
            ->assertOk();

        $this->assertDatabaseMissing('reminders', [
            'remindable_type' => 'Schedule',
            'remindable_id' => $scheduleId,
        ]);
    }

    public function test_assignments_unified_list_3_status_progress_and_reminder_cleanup(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $classRes = $this->actingAs($owner)->postJson('/api/v1/classrooms', [
            'name' => 'Algoritma & Struktur Data',
            'lecturer_name' => 'Dr. Andi',
            'class_code' => 'ASD-01',
        ]);
        $classId = $classRes->json('data.id');

        $this->actingAs($member)
            ->postJson('/api/v1/classrooms/join', ['class_code' => 'ASD-01'])
            ->assertOk();

        $taskRes = $this->actingAs($owner)->postJson('/api/v1/assignments', [
            'class_id' => $classId,
            'title' => 'Analisis ERD Perpustakaan',
            'description' => 'Buat ERD lengkap dan normalisasi 3NF',
            'due_date' => now()->addDays(3)->toIso8601String(),
            'remind_h24' => true,
            'remind_h3' => true,
            'links' => [['title' => 'Folder Pengumpulan', 'external_url' => 'https://drive.google.com/drive/folders/abc']],
        ]);

        $taskRes->assertCreated()
            ->assertJsonCount(1, 'data.attachments');

        $taskId = $taskRes->json('data.id');

        // Add an assigned group workspace task for $member to test unified list
        $workspace = Workspace::create([
            'class_id' => $classId,
            'created_by' => $member->id,
            'name' => 'Kelompok 6',
            'is_private' => true,
        ]);
        WorkspaceMember::firstOrCreate(
            ['workspace_id' => $workspace->id, 'user_id' => $member->id],
            ['role' => 'leader']
        );
        WorkspaceTask::create([
            'workspace_id' => $workspace->id,
            'assignee_id' => $member->id,
            'created_by' => $member->id,
            'title' => 'Cleaning Dataset',
            'due_date' => now()->addDays(4),
            'weight' => 3,
            'status' => 'In Progress',
        ]);

        // Unified assignments shows both Task & WorkspaceTask
        $this->actingAs($member)
            ->getJson('/api/v1/assignments?tab=all')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($member)
            ->getJson('/api/v1/assignments?tab=group')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.item_type', 'WorkspaceTask');

        // Progress: todo -> in_progress -> done
        $this->actingAs($member)
            ->patchJson("/api/v1/assignments/{$taskId}/progress", [
                'status' => 'in_progress',
                'personal_note' => 'Sedang merapikan kardinalitas relasi',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        $this->actingAs($member)
            ->patchJson("/api/v1/assignments/{$taskId}/progress", [
                'status' => 'done',
                'personal_note' => 'Sudah upload ke Drive',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'done');

        // Unsent reminders deleted when marked done
        $this->assertDatabaseMissing('reminders', [
            'user_id' => $member->id,
            'remindable_type' => 'Task',
            'remindable_id' => $taskId,
            'is_sent' => false,
        ]);

        // Classroom assignments progress badge shows 1/2 completed
        $this->actingAs($owner)
            ->getJson("/api/v1/classrooms/{$classId}/assignments")
            ->assertOk()
            ->assertJsonPath('data.0.completed_members', 1)
            ->assertJsonPath('data.0.total_members', 2);
    }

    public function test_local_and_offset_datetimes_are_normalized_to_utc(): void
    {
        $owner = User::factory()->create(['timezone' => 'Asia/Jakarta']);

        $classRes = $this->actingAs($owner)->postJson('/api/v1/classrooms', [
            'name' => 'Pemrograman Web',
            'lecturer_name' => 'Ir. Budi',
            'class_code' => 'WEB-UTC',
        ]);
        $classId = $classRes->json('data.id');

        // Explicit +07:00 offset
        $this->actingAs($owner)->postJson('/api/v1/schedules', [
            'class_id' => $classId,
            'title' => 'Sesi Offset WIB',
            'start_time' => '2030-01-15T18:00:00+07:00',
            'end_time' => '2030-01-15T20:00:00+07:00',
        ])
            ->assertCreated()
            ->assertJsonPath('data.start_time', '2030-01-15T11:00:00.000000Z');

        // Naive datetime without offset falls back to user's timezone (Asia/Jakarta = UTC+7)
        $this->actingAs($owner)->postJson('/api/v1/schedules', [
            'class_id' => $classId,
            'title' => 'Sesi Naive WIB',
            'start_time' => '2030-01-16 18:00:00',
            'end_time' => '2030-01-16 20:00:00',
        ])
            ->assertCreated()
            ->assertJsonPath('data.start_time', '2030-01-16T11:00:00.000000Z');
    }
}
