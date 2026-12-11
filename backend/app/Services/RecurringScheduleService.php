<?php

namespace App\Services;

use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;

class RecurringScheduleService
{
    private const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public function formatScheduleSummary(
        ?int $dayOfWeek,
        ?string $startClock,
        ?string $endClock,
        ?string $timeSlot = null,
        ?string $timezone = 'Asia/Jakarta',
    ): ?string {
        if (! $dayOfWeek || ! $startClock) {
            return null;
        }

        $dayLabel = self::DAY_NAMES[$dayOfWeek] ?? 'Senin';
        $tzShort = match ($timezone) {
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => 'WIB',
        };

        $range = $endClock ? "{$startClock} – {$endClock} {$tzShort}" : "{$startClock} {$tzShort}";
        $slotSuffix = $timeSlot ? " (Sesi {$timeSlot})" : '';

        return "{$dayLabel}, {$range}{$slotSuffix}";
    }

    public function generateForClassroom(
        Classroom $classroom,
        User $actor,
        bool $replaceFutureRecurring = false,
        int $remindMinutes = 30,
    ): int {
        if (
            ! $classroom->schedule_day_of_week
            || ! $classroom->schedule_start_clock
            || ! $classroom->semester_start_date
            || ! $classroom->total_meetings
        ) {
            return 0;
        }

        $tz = $actor->timezone ?: 'Asia/Jakarta';
        $nowUtc = now();

        $startingMeetingNumber = 1;
        if ($replaceFutureRecurring) {
            $todayStartUtc = now($tz)->startOfDay()->utc();
            $futureIds = $classroom->schedules()
                ->where('is_recurring', true)
                ->where('start_time', '>=', $todayStartUtc)
                ->pluck('id');

            if ($futureIds->isNotEmpty()) {
                Reminder::where('remindable_type', 'Schedule')
                    ->whereIn('remindable_id', $futureIds)
                    ->delete();
                Schedule::whereIn('id', $futureIds)->delete();
            }

            $pastCount = $classroom->schedules()
                ->where('is_recurring', true)
                ->where('start_time', '<', $todayStartUtc)
                ->count();
            $startingMeetingNumber = $pastCount + 1;
        }

        $baseDateStr = Carbon::parse($classroom->semester_start_date)->format('Y-m-d');
        $anchorDate = Carbon::parse($baseDateStr, $tz)->startOfDay();
        $targetIsoDay = (int) $classroom->schedule_day_of_week;
        $dayOffset = ($targetIsoDay - $anchorDate->dayOfWeekIso + 7) % 7;
        $firstSessionDate = $anchorDate->copy()->addDays($dayOffset);

        $totalMeetings = max(1, min(32, (int) $classroom->total_meetings));
        $initialMode = in_array($classroom->initial_mode, ['offline', 'online', 'tbd'], true)
            ? $classroom->initial_mode
            : 'tbd';
        $initialModeWeeks = $classroom->initial_mode_weeks;

        $memberIds = ClassMember::where('class_id', $classroom->id)->pluck('user_id');
        if ($memberIds->isEmpty()) {
            $memberIds = collect([$actor->id]);
        }

        $createdCount = 0;
        $remindersToInsert = [];

        for ($meeting = 1; $meeting <= $totalMeetings; $meeting++) {
            if ($meeting < $startingMeetingNumber) {
                continue;
            }

            $sessionDate = $firstSessionDate->copy()->addWeeks($meeting - 1)->format('Y-m-d');
            $startUtc = Carbon::createFromFormat('Y-m-d H:i', "{$sessionDate} {$classroom->schedule_start_clock}", $tz)->utc();

            $endUtc = null;
            if ($classroom->schedule_end_clock) {
                $candidateEnd = Carbon::createFromFormat('Y-m-d H:i', "{$sessionDate} {$classroom->schedule_end_clock}", $tz)->utc();
                if ($candidateEnd->gt($startUtc)) {
                    $endUtc = $candidateEnd;
                }
            }

            if ($initialMode === 'tbd') {
                $mode = 'tbd';
            } elseif ($initialModeWeeks !== null) {
                $mode = $meeting <= (int) $initialModeWeeks ? $initialMode : 'tbd';
            } else {
                $mode = $initialMode;
            }

            $scheduleCategory = ($classroom->class_type === 'praktikum') ? 'praktikum' : 'kuliah';
            $resolvedLocation = match ($mode) {
                'offline' => $classroom->default_location,
                'online' => $classroom->virtual_class_url,
                default => null,
            };

            $schedule = Schedule::create([
                'class_id' => $classroom->id,
                'created_by' => $actor->id,
                'title' => "Pertemuan {$meeting}",
                'category' => $scheduleCategory,
                'delivery_mode' => $mode,
                'location' => $resolvedLocation,
                'description' => null,
                'start_time' => $startUtc,
                'end_time' => $endUtc,
                'time_slot_label' => $classroom->schedule_time_slot,
                'is_recurring' => true,
                'meeting_number' => $meeting,
                'remind_before_minutes' => $remindMinutes,
            ]);

            $createdCount++;

            if ($remindMinutes > 0) {
                $remindAt = $startUtc->copy()->subMinutes($remindMinutes);
                if ($remindAt->isFuture()) {
                    foreach ($memberIds as $memberId) {
                        $remindersToInsert[] = [
                            'user_id' => $memberId,
                            'remindable_type' => 'Schedule',
                            'remindable_id' => $schedule->id,
                            'reminder_label' => Schedule::formatReminderLabel($remindMinutes),
                            'remind_at' => $remindAt,
                            'is_sent' => false,
                            'attempts' => 0,
                            'created_at' => $nowUtc,
                            'updated_at' => $nowUtc,
                        ];
                    }
                }
            }
        }

        if ($remindersToInsert !== []) {
            foreach (array_chunk($remindersToInsert, 200) as $chunk) {
                Reminder::insert($chunk);
            }
        }

        return $createdCount;
    }

    public function modeCountsForClassroom(Classroom $classroom): array
    {
        $nowStart = now()->startOfDay()->utc();
        $row = $classroom->schedules()
            ->selectRaw("
                COUNT(*) as total_count,
                COUNT(CASE WHEN delivery_mode = 'offline' THEN 1 END) as offline_count,
                COUNT(CASE WHEN delivery_mode = 'online' THEN 1 END) as online_count,
                COUNT(CASE WHEN delivery_mode = 'tbd' OR delivery_mode IS NULL THEN 1 END) as tbd_count,
                COUNT(CASE WHEN (delivery_mode = 'tbd' OR delivery_mode IS NULL) AND start_time >= ? THEN 1 END) as upcoming_tbd_count
            ", [$nowStart])
            ->first();

        return [
            'total' => (int) ($row->total_count ?? 0),
            'offline' => (int) ($row->offline_count ?? 0),
            'online' => (int) ($row->online_count ?? 0),
            'tbd' => (int) ($row->tbd_count ?? 0),
            'upcoming_tbd' => (int) ($row->upcoming_tbd_count ?? 0),
        ];
    }
}
