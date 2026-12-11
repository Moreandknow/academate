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

    public function test_recurring_semester_schedule_generation_and_delivery_mode_permissions(): void
    {
        $owner = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $member = User::factory()->create(['timezone' => 'Asia/Jakarta']);

        // Owner creates a class with 8 recurring meetings: first 6 offline, remaining 2 TBD
        $classRes = $this->actingAs($owner)->postJson('/api/v1/classrooms', [
            'name' => 'Graf & Analisis Algoritma',
            'lecturer_name' => 'Dr. Avinanta',
            'default_location' => 'Ruang E244',
            'class_code' => 'GAA-01',
            'generate_schedule' => true,
            'schedule_day_of_week' => 2,
            'schedule_start_clock' => '10:30',
            'schedule_end_clock' => '13:30',
            'schedule_time_slot' => '4/5/6',
            'semester_start_date' => '2030-02-05',
            'total_meetings' => 8,
            'initial_mode' => 'offline',
            'initial_mode_weeks' => 6,
            'slot_config_start' => '07:30',
            'slot_config_minutes' => 60,
            'remind_before_minutes' => 30,
        ]);

        $classRes->assertCreated()
            ->assertJsonPath('generated_schedules_count', 8)
            ->assertJsonPath('data.schedule_time_slot', '4/5/6');

        $classId = $classRes->json('data.id');
        $this->assertNotEmpty($classRes->json('data.schedule_summary'));

        $this->actingAs($member)
            ->postJson('/api/v1/classrooms/join', ['class_code' => 'GAA-01'])
            ->assertOk();

        $listRes = $this->actingAs($owner)->getJson("/api/v1/classrooms/{$classId}/schedules");
        $listRes->assertOk()
            ->assertJsonPath('counts.total', 8)
            ->assertJsonPath('counts.offline', 6)
            ->assertJsonPath('counts.online', 0)
            ->assertJsonPath('counts.tbd', 2)
            ->assertJsonPath('data.0.delivery_mode', 'offline')
            ->assertJsonPath('data.0.time_slot_label', '4/5/6')
            ->assertJsonPath('data.6.delivery_mode', 'tbd');

        $meeting7Id = $listRes->json('data.6.id');

        // Member cannot change delivery_mode on recurring base schedule
        $this->actingAs($member)
            ->patchJson("/api/v1/schedules/{$meeting7Id}/mode", [
                'delivery_mode' => 'online',
                'location' => 'https://meet.google.com/aaa-bbbb-ccc',
            ])
            ->assertForbidden();

        // Owner changes meeting 7 to online, then back to offline (default_location restored when location omitted)
        $this->actingAs($owner)
            ->patchJson("/api/v1/schedules/{$meeting7Id}/mode", [
                'delivery_mode' => 'online',
                'location' => 'https://meet.google.com/aaa-bbbb-ccc',
            ])
            ->assertOk()
            ->assertJsonPath('data.delivery_mode', 'online')
            ->assertJsonPath('data.location', 'https://meet.google.com/aaa-bbbb-ccc');

        $this->actingAs($owner)
            ->patchJson("/api/v1/schedules/{$meeting7Id}/mode", [
                'delivery_mode' => 'offline',
            ])
            ->assertOk()
            ->assertJsonPath('data.delivery_mode', 'offline')
            ->assertJsonPath('data.location', 'Ruang E244');

        // Member CAN add an extra replacement session ('pengganti') and update its mode
        $extraRes = $this->actingAs($member)->postJson('/api/v1/schedules', [
            'class_id' => $classId,
            'title' => 'Kuliah Pengganti Minggu 7',
            'category' => 'pengganti',
            'delivery_mode' => 'online',
            'location' => 'https://zoom.us/j/998877',
            'start_time' => '2030-03-20T13:30:00+07:00',
            'end_time' => '2030-03-20T15:30:00+07:00',
            'time_slot_label' => '7/8',
        ]);

        $extraRes->assertCreated()
            ->assertJsonPath('data.category', 'pengganti')
            ->assertJsonPath('data.delivery_mode', 'online')
            ->assertJsonPath('data.is_recurring', false)
            ->assertJsonPath('data.time_slot_label', '7/8');

        // Creating a schedule without a title automatically falls back to its category label
        $autoTitledRes = $this->actingAs($member)->postJson('/api/v1/schedules', [
            'class_id' => $classId,
            'title' => '',
            'category' => 'pengganti',
            'start_time' => '2030-03-21T13:30:00+07:00',
            'end_time' => '2030-03-21T15:30:00+07:00',
        ]);

        $autoTitledRes->assertCreated()
            ->assertJsonPath('data.title', 'Kuliah Pengganti');

        // Clearing title on update also falls back cleanly
        $autoId = $autoTitledRes->json('data.id');
        $this->actingAs($member)
            ->putJson("/api/v1/schedules/{$autoId}", [
                'title' => null,
                'category' => 'praktikum',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Praktikum');

        $extraId = $extraRes->json('data.id');
        $this->actingAs($member)
            ->patchJson("/api/v1/schedules/{$extraId}/mode", [
                'delivery_mode' => 'offline',
            ])
            ->assertOk()
            ->assertJsonPath('data.location', 'Ruang E244');

        // Member cannot call generateSchedules; owner can regenerate future recurring schedules
        $this->actingAs($member)
            ->postJson("/api/v1/classrooms/{$classId}/schedules/generate", [
                'schedule_day_of_week' => 3,
                'schedule_start_clock' => '09:30',
                'schedule_end_clock' => '11:30',
                'semester_start_date' => '2030-02-06',
                'total_meetings' => 4,
                'initial_mode' => 'online',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->postJson("/api/v1/classrooms/{$classId}/schedules/generate", [
                'schedule_day_of_week' => 3,
                'schedule_start_clock' => '09:30',
                'schedule_end_clock' => '11:30',
                'schedule_time_slot' => '3/4',
                'semester_start_date' => '2030-02-06',
                'total_meetings' => 4,
                'initial_mode' => 'online',
                'replace_future_recurring' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.generated_count', 4)
            ->assertJsonPath('data.counts.online', 4);
    }

    public function test_praktikum_classroom_and_moodle_virtual_class_url_behavior(): void
    {
        $owner = User::factory()->create(['timezone' => 'Asia/Jakarta']);

        // Regular class requires lecturer_name and supports virtual_class_url + 5 initial offline weeks
        $this->actingAs($owner)->postJson('/api/v1/classrooms', [
            'name' => 'Matkul Tanpa Dosen',
            'class_type' => 'kuliah',
        ])->assertUnprocessable();

        $kuliahRes = $this->actingAs($owner)->postJson('/api/v1/classrooms', [
            'name' => 'Keamanan Informasi (3KA04)',
            'class_type' => 'kuliah',
            'lecturer_name' => 'Dr. Sari',
            'default_location' => 'Ruang E322',
            'virtual_class_url' => 'https://vclass.kampus.ac.id/course/view.php?id=42',
            'generate_schedule' => true,
            'schedule_day_of_week' => 1,
            'schedule_start_clock' => '08:00',
            'schedule_end_clock' => '10:30',
            'schedule_time_slot' => '1/2/3',
            'semester_start_date' => '2030-03-04',
            'total_meetings' => 7,
            'initial_mode' => 'offline',
            'initial_mode_weeks' => 5,
        ]);

        $kuliahRes->assertCreated()
            ->assertJsonPath('data.class_type', 'kuliah')
            ->assertJsonPath('data.virtual_class_url', 'https://vclass.kampus.ac.id/course/view.php?id=42');

        $kuliahId = $kuliahRes->json('data.id');
        $kuliahSchedules = $this->actingAs($owner)->getJson("/api/v1/classrooms/{$kuliahId}/schedules");
        $kuliahSchedules->assertOk()
            ->assertJsonPath('counts.offline', 5)
            ->assertJsonPath('counts.tbd', 2);

        $meeting6Id = $kuliahSchedules->json('data.5.id');
        $this->actingAs($owner)->patchJson("/api/v1/schedules/{$meeting6Id}/mode", [
            'delivery_mode' => 'online',
        ])
            ->assertOk()
            ->assertJsonPath('data.location', 'https://vclass.kampus.ac.id/course/view.php?id=42');

        // Praktikum cannot use mixed/tbd mode
        $this->actingAs($owner)->postJson('/api/v1/classrooms', [
            'name' => 'Praktikum Basis Data',
            'class_type' => 'praktikum',
            'initial_mode' => 'tbd',
        ])->assertUnprocessable();

        // Praktikum Offline: no lecturer_name, keeps default_location, clears virtual_class_url
        $prakOff = $this->actingAs($owner)->postJson('/api/v1/classrooms', [
            'name' => 'Praktikum Basis Data (3KA04)',
            'class_type' => 'praktikum',
            'default_location' => 'Lab Terpadu Lt. 3',
            'virtual_class_url' => 'https://should-be-ignored.example.com',
            'generate_schedule' => true,
            'schedule_day_of_week' => 4,
            'schedule_start_clock' => '13:00',
            'schedule_end_clock' => '15:30',
            'schedule_time_slot' => '6/7/8',
            'semester_start_date' => '2030-03-07',
            'total_meetings' => 6,
            'initial_mode' => 'offline',
        ]);

        $prakOff->assertCreated()
            ->assertJsonPath('data.class_type', 'praktikum')
            ->assertJsonPath('data.lecturer_name', null)
            ->assertJsonPath('data.default_location', 'Lab Terpadu Lt. 3')
            ->assertJsonPath('data.virtual_class_url', null);

        $this->actingAs($owner)->getJson("/api/v1/classrooms/{$prakOff->json('data.id')}/schedules")
            ->assertOk()
            ->assertJsonPath('counts.offline', 6)
            ->assertJsonPath('data.0.category', 'praktikum')
            ->assertJsonPath('data.0.location', 'Lab Terpadu Lt. 3');

        // Praktikum Online: no lecturer_name, clears default_location, keeps virtual_class_url
        $prakOn = $this->actingAs($owner)->postJson('/api/v1/classrooms', [
            'name' => 'Praktikum Pemrograman Web (3KA04)',
            'class_type' => 'praktikum',
            'default_location' => 'Should Be Ignored',
            'virtual_class_url' => 'https://vclass.kampus.ac.id/mod/bbb/123',
            'generate_schedule' => true,
            'schedule_day_of_week' => 5,
            'schedule_start_clock' => '10:00',
            'schedule_end_clock' => '11:40',
            'schedule_time_slot' => '3/4',
            'semester_start_date' => '2030-03-08',
            'total_meetings' => 5,
            'initial_mode' => 'online',
        ]);

        $prakOn->assertCreated()
            ->assertJsonPath('data.class_type', 'praktikum')
            ->assertJsonPath('data.lecturer_name', null)
            ->assertJsonPath('data.default_location', null)
            ->assertJsonPath('data.virtual_class_url', 'https://vclass.kampus.ac.id/mod/bbb/123');

        $this->actingAs($owner)->getJson("/api/v1/classrooms/{$prakOn->json('data.id')}/schedules")
            ->assertOk()
            ->assertJsonPath('counts.online', 5)
            ->assertJsonPath('data.0.category', 'praktikum')
            ->assertJsonPath('data.0.location', 'https://vclass.kampus.ac.id/mod/bbb/123');
    }
}
