<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DashboardSearchNotificationTelegramTest extends TestCase
{
    use RefreshDatabase;

    public function test_classroom_lookup_tab_counts_dashboard_summary_and_global_search(): void
    {
        $owner = User::factory()->create(['name' => 'Jennifer Laurent', 'timezone' => 'Asia/Jakarta']);
        $student = User::factory()->create(['name' => 'Rizky Pratama', 'timezone' => 'Asia/Jakarta']);

        $classRes = $this->actingAs($owner)->postJson('/api/v1/classrooms', [
            'name' => 'Sistem Basis Data (3KA04)',
            'lecturer_name' => 'Dr. Hendra Wijaya',
            'class_code' => 'BD-3KA04',
        ]);
        $classId = $classRes->json('data.id');

        // 2.2B Lookup before join
        $this->actingAs($student)
            ->getJson('/api/v1/classrooms/lookup?code=bd-3ka04')
            ->assertOk()
            ->assertJsonPath('data.name', 'Sistem Basis Data (3KA04)')
            ->assertJsonPath('data.members_count', 1)
            ->assertJsonPath('data.already_joined', false);

        $this->actingAs($student)
            ->postJson('/api/v1/classrooms/join', ['class_code' => 'BD-3KA04'])
            ->assertOk();

        // Classrooms index counts
        $this->actingAs($student)
            ->getJson('/api/v1/classrooms')
            ->assertOk()
            ->assertJsonPath('counts.all', 1)
            ->assertJsonPath('counts.member', 1)
            ->assertJsonPath('counts.owner', 0);

        // Schedule today + task + material + note for dashboard & search
        $this->actingAs($owner)->postJson('/api/v1/schedules', [
            'class_id' => $classId,
            'title' => 'Kuliah Normalisasi Lanjut',
            'category' => 'kuliah',
            'start_time' => now('Asia/Jakarta')->setTime(10, 0)->utc()->toIso8601String(),
        ])->assertCreated();

        $this->actingAs($owner)->postJson('/api/v1/assignments', [
            'class_id' => $classId,
            'title' => 'Analisis Normalisasi 3NF',
            'due_date' => now('Asia/Jakarta')->setTime(23, 0)->utc()->toIso8601String(),
        ])->assertCreated();

        $this->actingAs($owner)->postJson('/api/v1/materials/link', [
            'class_id' => $classId,
            'title' => 'Video Normalisasi',
            'external_url' => 'https://youtube.com/watch?v=example',
        ])->assertCreated();

        $this->actingAs($student)->postJson('/api/v1/notes', [
            'title' => 'Ringkasan Normalisasi',
            'content' => '1NF 2NF 3NF BCNF',
            'class_id' => $classId,
            'is_shared' => false,
        ])->assertCreated();

        // Dashboard summary
        $this->actingAs($student)
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.sidebar_counts.classes_count', 1)
            ->assertJsonPath('data.sidebar_counts.active_assignments_count', 1)
            ->assertJsonPath('data.kpi.today_schedules_count', 1)
            ->assertJsonPath('data.kpi.upcoming_tasks_count', 1)
            ->assertJsonPath('data.kpi.notes_and_materials_count', 2);

        // Global search Ctrl+K
        $this->actingAs($student)
            ->getJson('/api/v1/search?q=Normalisasi')
            ->assertOk()
            ->assertJsonPath('data.counts.materials', 1)
            ->assertJsonPath('data.counts.tasks', 1)
            ->assertJsonPath('data.counts.notes', 1)
            ->assertJsonPath('data.counts.all', 3);
    }

    public function test_notifications_telegram_pairing_preferences_test_and_reminder_command(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]], 200),
        ]);
        config()->set('services.telegram.bot_token', 'fake-bot-token');
        config()->set('services.telegram.webhook_secret', 'secret-123');

        $user = User::factory()->create(['name' => 'Jennifer Laurent']);

        Notification::create([
            'user_id' => $user->id,
            'category' => 'tenggat',
            'title' => 'Pengingat Tenggat',
            'message' => 'Jatuh tempo malam ini',
            'is_read' => false,
            'created_at' => now(),
        ]);

        // Unread notification counts & mark read
        $notifRes = $this->actingAs($user)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('counts.tenggat', 1);

        $notifId = $notifRes->json('data.0.id');
        $this->actingAs($user)->patchJson("/api/v1/notifications/{$notifId}/read")->assertOk();
        $this->actingAs($user)->getJson('/api/v1/notifications')->assertJsonPath('unread_count', 0);

        // Generate pairing token & link via Telegram webhook
        $tokenRes = $this->actingAs($user)
            ->postJson('/api/v1/telegram/link-token')
            ->assertCreated();

        $code = $tokenRes->json('data.token');
        $this->assertStringStartsWith('ACA-', $code);

        $this->postJson('/api/v1/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 987654321],
                'from' => ['username' => 'jennifer_aca'],
                'text' => "/link {$code}",
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret-123'])->assertOk()->assertJsonPath('ok', true);

        // Status, preferences, and test notification
        $this->actingAs($user)
            ->getJson('/api/v1/telegram/status')
            ->assertOk()
            ->assertJsonPath('data.is_connected', true)
            ->assertJsonPath('data.connection.telegram_username', '@jennifer_aca');

        $this->actingAs($user)
            ->putJson('/api/v1/telegram/preferences', [
                'remind_schedule_mins' => 15,
                'stop_on_task_done' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.remind_schedule_mins', 15);

        $this->actingAs($user)
            ->postJson('/api/v1/telegram/test')
            ->assertOk()
            ->assertJsonPath('data.sent', true);

        // Create due task & schedule reminders and run SendDueReminders command
        $classRes = $this->actingAs($user)->postJson('/api/v1/classrooms', [
            'name' => 'Sistem Basis Data',
            'lecturer_name' => 'Dr. Hendra',
            'default_location' => 'Ruang E422',
            'class_code' => 'SBD-TG',
        ]);
        $classId = $classRes->json('data.id');

        $taskRes = $this->actingAs($user)->postJson('/api/v1/assignments', [
            'class_id' => $classId,
            'title' => 'Tugas Uji Telegram',
            'due_date' => now()->addHours(2)->toIso8601String(),
        ]);

        $schedRes = $this->actingAs($user)->postJson('/api/v1/schedules', [
            'class_id' => $classId,
            'title' => 'Kuliah Offline Uji Telegram',
            'category' => 'kuliah',
            'delivery_mode' => 'offline',
            'start_time' => now()->addHours(2)->toIso8601String(),
            'remind_before_minutes' => 60,
        ]);

        $reminder = Reminder::create([
            'user_id' => $user->id,
            'remindable_type' => 'Task',
            'remindable_id' => $taskRes->json('data.id'),
            'reminder_label' => 'H-3j',
            'remind_at' => now()->subMinute(),
            'is_sent' => false,
        ]);

        $schedReminder = Reminder::create([
            'user_id' => $user->id,
            'remindable_type' => 'Schedule',
            'remindable_id' => $schedRes->json('data.id'),
            'reminder_label' => 'H-1j',
            'remind_at' => now()->subMinute(),
            'is_sent' => false,
        ]);

        $this->artisan('academate:send-reminders')->assertSuccessful();

        $this->assertDatabaseHas('reminders', [
            'id' => $reminder->id,
            'is_sent' => true,
        ]);

        $this->assertDatabaseHas('reminders', [
            'id' => $schedReminder->id,
            'is_sent' => true,
        ]);

        Http::assertSent(function ($request) {
            $text = (string) ($request['text'] ?? '');

            return str_contains($text, 'Offline (Tatap Muka)') && str_contains($text, 'Ruang E422');
        });

        // Disconnect
        $this->actingAs($user)->deleteJson('/api/v1/telegram/disconnect')->assertOk();
        $this->actingAs($user)->getJson('/api/v1/telegram/status')->assertJsonPath('data.is_connected', false);
    }

    public function test_local_telegram_polling_command_links_user_account(): void
    {
        $user = User::factory()->create(['name' => 'Jennifer Laurent']);

        $tokenRes = $this->actingAs($user)
            ->postJson('/api/v1/telegram/link-token')
            ->assertCreated();

        $code = $tokenRes->json('data.token');

        config()->set('services.telegram.bot_token', 'fake-bot-token');
        Http::fake([
            'https://api.telegram.org/*/getMe' => Http::response([
                'ok' => true,
                'result' => ['id' => 123, 'is_bot' => true, 'username' => 'AcademateTestBot'],
            ], 200),
            'https://api.telegram.org/*/getUpdates*' => Http::response([
                'ok' => true,
                'result' => [
                    [
                        'update_id' => 1001,
                        'message' => [
                            'chat' => ['id' => 555666777],
                            'from' => ['username' => 'jennifer_poll'],
                            'text' => "/link {$code}",
                        ],
                    ],
                ],
            ], 200),
            'https://api.telegram.org/*/sendMessage' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 2],
            ], 200),
        ]);

        $this->artisan('academate:telegram-poll --once')->assertSuccessful();

        $this->assertDatabaseHas('telegram_connections', [
            'user_id' => $user->id,
            'telegram_chat_id' => '555666777',
            'telegram_username' => '@jennifer_poll',
            'is_active' => true,
        ]);
    }
}
