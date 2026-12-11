<?php

namespace App\Console\Commands;

use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\TaskCompletion;
use App\Models\WorkspaceTask;
use App\Services\TelegramBotService;
use Illuminate\Console\Command;

class SendDueReminders extends Command
{
    protected $signature = 'academate:send-reminders {--limit=50}';

    protected $description = 'Send due academic schedule and deadline reminders via Telegram Bot API';

    public function handle(TelegramBotService $bot): int
    {
        $limit = (int) $this->option('limit');

        $reminders = Reminder::query()
            ->where('is_sent', false)
            ->where('attempts', '<', 3)
            ->where('remind_at', '<=', now())
            ->with(['user.telegramConnection'])
            ->orderBy('remind_at')
            ->limit($limit)
            ->get();

        $sentCount = 0;

        foreach ($reminders as $reminder) {
            $user = $reminder->user;
            $connection = $user?->telegramConnection;

            if (! $user || ! $connection || ! $connection->is_active) {
                continue;
            }

            if ($this->shouldSkip($reminder, $connection->remind_schedule_mins, $connection->stop_on_task_done, $connection->remind_task_h24, $connection->remind_task_h3)) {
                $reminder->delete();

                continue;
            }

            $message = $this->formatReminderMessage($reminder, $user->timezone ?: 'Asia/Jakarta');
            if ($message === null) {
                $reminder->delete();

                continue;
            }

            $ok = $bot->sendMessage($connection->telegram_chat_id, $message);

            if ($ok) {
                $reminder->update([
                    'is_sent' => true,
                    'sent_at' => now(),
                    'attempts' => $reminder->attempts + 1,
                ]);
                $sentCount++;
            } else {
                $reminder->increment('attempts');
            }
        }

        $this->info("Processed {$reminders->count()} reminders, sent {$sentCount}.");

        return self::SUCCESS;
    }

    private function shouldSkip(Reminder $reminder, int $scheduleMins, bool $stopOnDone, bool $h24, bool $h3): bool
    {
        if ($reminder->remindable_type === 'Schedule') {
            return $scheduleMins === 0;
        }

        if ($reminder->remindable_type === 'Task') {
            if ($reminder->reminder_label === 'H-24j' && ! $h24) {
                return true;
            }
            if ($reminder->reminder_label === 'H-3j' && ! $h3) {
                return true;
            }
            if ($stopOnDone) {
                return TaskCompletion::where('task_id', $reminder->remindable_id)
                    ->where('user_id', $reminder->user_id)
                    ->where('status', 'done')
                    ->exists();
            }
        }

        if ($reminder->remindable_type === 'WorkspaceTask' && $stopOnDone) {
            $task = WorkspaceTask::find($reminder->remindable_id);

            return ! $task || $task->status === 'Done';
        }

        return false;
    }

    private function formatReminderMessage(Reminder $reminder, string $timezone): ?string
    {
        $label = $reminder->reminder_label ? " ({$reminder->reminder_label})" : '';

        if ($reminder->remindable_type === 'Schedule') {
            $schedule = Schedule::with('classroom:id,name,default_location,virtual_class_url')->find($reminder->remindable_id);
            if (! $schedule) {
                return null;
            }
            $tzShort = match ($timezone) {
                'Asia/Makassar' => 'WITA',
                'Asia/Jayapura' => 'WIT',
                default => 'WIB',
            };
            $time = $schedule->start_time->copy()->timezone($timezone)->format('d/m/Y H:i') . " {$tzShort}";
            $modeLabel = match ($schedule->delivery_mode) {
                'offline' => 'Offline (Tatap Muka)',
                'online' => 'Online (Daring)',
                default => 'Belum Ditentukan (TBD)',
            };

            $location = $schedule->location;
            if (blank($location)) {
                $location = match ($schedule->delivery_mode) {
                    'offline' => $schedule->classroom?->default_location,
                    'online' => $schedule->classroom?->virtual_class_url,
                    default => null,
                };
            }

            $lines = [
                '<b>Pengingat Jadwal' . e($label) . '</b>',
                e($schedule->title),
                'Kelas: ' . e($schedule->classroom?->name ?? '-'),
                'Waktu: ' . e($time),
                'Status: ' . e($modeLabel),
            ];

            if (! blank($location)) {
                $locPrefix = $schedule->delivery_mode === 'online' ? 'Tautan' : 'Lokasi';
                $lines[] = "{$locPrefix}: " . e($location);
            }

            return implode("\n", $lines);
        }

        if ($reminder->remindable_type === 'Task') {
            $task = Task::with('classroom:id,name')->find($reminder->remindable_id);
            if (! $task) {
                return null;
            }
            $due = $task->due_date->copy()->timezone($timezone)->format('d/m/Y H:i');

            return "<b>Pengingat Tenggat Tugas{$label}</b>\n{$task->title}\nKelas: {$task->classroom?->name}\nTenggat: {$due}";
        }

        if ($reminder->remindable_type === 'WorkspaceTask') {
            $wt = WorkspaceTask::with('workspace:id,name')->find($reminder->remindable_id);
            if (! $wt) {
                return null;
            }
            $due = $wt->due_date->copy()->timezone($timezone)->format('d/m/Y H:i');

            return "<b>Pengingat Tugas Kelompok{$label}</b>\n{$wt->title}\nKelompok: {$wt->workspace?->name}\nTenggat: {$due}";
        }

        return null;
    }
}
