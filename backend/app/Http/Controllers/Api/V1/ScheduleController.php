<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\WorkspaceTask;
use App\Services\PolymorphicAttachmentService;
use App\Support\DateTimeInput;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly PolymorphicAttachmentService $attachments,
    ) {}

    public function calendar(Request $request): JsonResponse
    {
        $user = $request->user();
        $filter = $request->query('filter', 'all');
        $classId = $request->query('class_id');

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start = Carbon::parse($request->query('start_date'))->startOfDay();
            $end = Carbon::parse($request->query('end_date'))->endOfDay();
        } else {
            $month = $request->query('month', now()->format('Y-m'));
            $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $end = $start->copy()->endOfMonth();
        }

        $items = $this->collectUserAgenda($user->id, $start, $end, $filter, $classId ? (int) $classId : null);

        return response()->json([
            'data' => [
                'range' => [
                    'start_date' => $start->toIso8601String(),
                    'end_date' => $end->toIso8601String(),
                ],
                'items' => $items->values(),
            ],
        ]);
    }

    public function agenda(Request $request): JsonResponse
    {
        $user = $request->user();
        $range = $request->query('range', 'this_week');
        $classId = $request->query('class_id');
        $category = $request->query('category');

        [$start, $end] = match ($range) {
            'next_week' => [now()->addWeek()->startOfWeek(), now()->addWeek()->endOfWeek()],
            'exam_week', 'all' => [now()->startOfDay(), now()->addMonths(6)->endOfDay()],
            default => [now()->startOfWeek(), now()->endOfWeek()],
        };

        $filter = $range === 'exam_week' || $category ? 'kuliah' : 'all';
        $items = $this->collectUserAgenda(
            $user->id,
            $start,
            $end,
            $filter,
            $classId ? (int) $classId : null,
            $range === 'exam_week' ? 'ujian' : ($category ?: null)
        );

        return response()->json([
            'data' => $items->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', Rule::in(['kuliah', 'pengganti', 'praktikum', 'ujian', 'diskusi', 'lainnya'])],
            'delivery_mode' => ['nullable', Rule::in(['offline', 'online', 'tbd'])],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_time' => ['required', 'date'],
            'end_time' => ['nullable', 'date', 'after:start_time'],
            'time_slot_label' => ['nullable', 'string', 'max:30'],
            'remind_before_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'mimes:ppt,pptx,pdf', 'max:25600'],
            'links' => ['nullable', 'array'],
            'links.*.title' => ['required_with:links.*', 'string', 'max:255'],
            'links.*.external_url' => ['required_with:links.*', 'url', 'max:500'],
        ]);

        $classroom = Classroom::findOrFail($validated['class_id']);
        Gate::authorize('createSchedule', $classroom);

        $user = $request->user();
        $category = $validated['category'] ?? 'kuliah';
        $resolvedTitle = trim((string) ($validated['title'] ?? ''));
        if ($resolvedTitle === '') {
            $resolvedTitle = Schedule::defaultTitleForCategory($category);
        }
        $deliveryMode = $validated['delivery_mode'] ?? 'tbd';
        $remindMins = $validated['remind_before_minutes'] ?? match (true) {
            $category === 'ujian' => 1440,
            $deliveryMode === 'online' => 30,
            default => 60,
        };
        $resolvedLocation = $validated['location'] ?? match ($deliveryMode) {
            'offline' => $classroom->default_location,
            'online' => $classroom->virtual_class_url,
            default => null,
        };

        $schedule = DB::transaction(function () use ($request, $validated, $classroom, $user, $category, $resolvedTitle, $remindMins, $deliveryMode, $resolvedLocation) {
            $schedule = Schedule::create([
                'class_id' => $classroom->id,
                'created_by' => $user->id,
                'title' => $resolvedTitle,
                'category' => $category,
                'delivery_mode' => $deliveryMode,
                'location' => $resolvedLocation,
                'description' => $validated['description'] ?? null,
                'start_time' => DateTimeInput::toUtc($validated['start_time'], $user),
                'end_time' => isset($validated['end_time']) ? DateTimeInput::toUtc($validated['end_time'], $user) : null,
                'time_slot_label' => $validated['time_slot_label'] ?? null,
                'is_recurring' => false,
                'remind_before_minutes' => $remindMins,
            ]);

            $this->attachments->syncNewAttachments(
                $schedule,
                $user,
                'schedules',
                $request->file('files', []),
                $validated['links'] ?? []
            );

            if ($remindMins > 0) {
                $this->syncScheduleReminders($schedule);
            }

            return $schedule;
        });

        return response()->json([
            'message' => 'Jadwal berhasil ditambahkan.',
            'data' => $schedule->load(['classroom:id,name,class_code,class_type,default_location,virtual_class_url,owner_id', 'attachments']),
        ], 201);
    }

    public function show(Request $request, Schedule $schedule): JsonResponse
    {
        Gate::authorize('view', $schedule);

        $schedule->load(['classroom:id,name,class_code,class_type,default_location,virtual_class_url,owner_id', 'creator:id,name,nim', 'attachments']);
        $schedule->setAttribute('can_edit', $request->user()->can('update', $schedule));

        return response()->json([
            'data' => $schedule,
        ]);
    }

    public function update(Request $request, Schedule $schedule): JsonResponse
    {
        Gate::authorize('update', $schedule);

        $validated = $request->validate([
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'category' => ['sometimes', 'required', Rule::in(['kuliah', 'pengganti', 'praktikum', 'ujian', 'diskusi', 'lainnya'])],
            'delivery_mode' => ['sometimes', Rule::in(['offline', 'online', 'tbd'])],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_time' => ['sometimes', 'required', 'date'],
            'end_time' => ['nullable', 'date'],
            'time_slot_label' => ['nullable', 'string', 'max:30'],
            'remind_before_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
        ]);

        $user = $request->user();
        if (array_key_exists('title', $validated)) {
            $trimmedTitle = trim((string) ($validated['title'] ?? ''));
            if ($trimmedTitle === '') {
                $trimmedTitle = ($schedule->is_recurring && $schedule->meeting_number)
                    ? "Pertemuan {$schedule->meeting_number}"
                    : Schedule::defaultTitleForCategory($validated['category'] ?? $schedule->category);
            }
            $validated['title'] = $trimmedTitle;
        }
        $effectiveStart = isset($validated['start_time'])
            ? DateTimeInput::toUtc($validated['start_time'], $user)
            : $schedule->start_time;

        if (isset($validated['start_time'])) {
            $validated['start_time'] = $effectiveStart;
        }

        if (! empty($validated['end_time'])) {
            $effectiveEnd = DateTimeInput::toUtc($validated['end_time'], $user);
            if ($effectiveEnd->lte($effectiveStart)) {
                return response()->json([
                    'message' => 'Waktu selesai harus lebih besar dari waktu mulai.',
                ], 422);
            }
            $validated['end_time'] = $effectiveEnd;
        }

        $shouldSyncReminders = array_key_exists('start_time', $validated) || array_key_exists('remind_before_minutes', $validated);

        $schedule->update($validated);
        $fresh = $schedule->fresh();
        if ($shouldSyncReminders) {
            $this->syncScheduleReminders($fresh);
        }
        $fresh->load(['classroom:id,name,class_code,class_type,default_location,virtual_class_url,owner_id', 'creator:id,name,nim', 'attachments']);
        $fresh->setAttribute('can_edit', $user->can('update', $fresh));

        return response()->json([
            'message' => 'Jadwal berhasil diperbarui.',
            'data' => $fresh,
        ]);
    }

    public function updateMode(Request $request, Schedule $schedule): JsonResponse
    {
        Gate::authorize('updateMode', $schedule);

        $validated = $request->validate([
            'delivery_mode' => ['required', Rule::in(['offline', 'online', 'tbd'])],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $schedule->load('classroom:id,name,class_code,class_type,default_location,virtual_class_url,owner_id');
        $nextMode = $validated['delivery_mode'];
        $defaultLoc = $schedule->classroom?->default_location;
        $virtualUrl = $schedule->classroom?->virtual_class_url;
        $currentLoc = $schedule->location;

        if ($request->has('location')) {
            $nextLocation = $validated['location'];
        } elseif ($nextMode === 'offline') {
            $nextLocation = (blank($currentLoc) || str_starts_with(strtolower((string) $currentLoc), 'http'))
                ? $defaultLoc
                : $currentLoc;
        } elseif ($nextMode === 'online') {
            $nextLocation = (blank($currentLoc) || ($defaultLoc && $currentLoc === $defaultLoc))
                ? $virtualUrl
                : $currentLoc;
        } else {
            $nextLocation = (($defaultLoc && $currentLoc === $defaultLoc) || ($virtualUrl && $currentLoc === $virtualUrl))
                ? null
                : $currentLoc;
        }

        $schedule->update([
            'delivery_mode' => $nextMode,
            'location' => $nextLocation,
        ]);

        $fresh = $schedule->fresh()->load(['classroom:id,name,class_code,class_type,default_location,virtual_class_url,owner_id', 'creator:id,name,nim', 'attachments']);
        $fresh->setAttribute('can_edit', $request->user()->can('update', $fresh));

        return response()->json([
            'message' => 'Status pertemuan berhasil diperbarui.',
            'data' => $fresh,
        ]);
    }

    public function destroy(Schedule $schedule): JsonResponse
    {
        Gate::authorize('delete', $schedule);

        $this->attachments->deleteAttachments($schedule);
        $schedule->reminders()->delete();
        $schedule->delete();

        return response()->json([
            'message' => 'Jadwal berhasil dihapus.',
        ]);
    }

    private function collectUserAgenda(
        int $userId,
        Carbon $start,
        Carbon $end,
        string $filter = 'all',
        ?int $classId = null,
        ?string $scheduleCategory = null,
    ): Collection {
        $classIds = ClassMember::where('user_id', $userId)
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->pluck('class_id');

        $items = collect();

        if (in_array($filter, ['all', 'kuliah'], true) && $classIds->isNotEmpty()) {
            $ownerClassIds = ClassMember::where('user_id', $userId)
                ->where('role', 'owner')
                ->pluck('class_id')
                ->all();

            $schedules = Schedule::whereIn('class_id', $classIds)
                ->whereBetween('start_time', [$start, $end])
                ->when($scheduleCategory, fn ($q) => $q->where('category', $scheduleCategory))
                ->with(['classroom:id,name,class_code,class_type,default_location,virtual_class_url,owner_id', 'attachments'])
                ->get()
                ->map(function (Schedule $s) use ($userId, $ownerClassIds) {
                    $isOwner = in_array($s->class_id, $ownerClassIds, true);

                    return [
                        'item_type' => 'Schedule',
                        'sub_category' => $s->category,
                        'delivery_mode' => $s->delivery_mode ?: 'tbd',
                        'item_id' => $s->id,
                        'class_id' => $s->class_id,
                        'class_name' => $s->classroom?->name,
                        'workspace_id' => null,
                        'workspace_name' => null,
                        'title' => $s->title,
                        'location' => $s->location,
                        'event_time' => $s->start_time?->toIso8601String(),
                        'end_time' => $s->end_time?->toIso8601String(),
                        'time_slot_label' => $s->time_slot_label,
                        'is_recurring' => (bool) $s->is_recurring,
                        'meeting_number' => $s->meeting_number,
                        'can_edit' => $s->is_recurring ? $isOwner : ($s->created_by === $userId || $isOwner),
                        'remind_before_minutes' => $s->remind_before_minutes,
                        'user_status' => 'scheduled',
                        'attachments' => $s->attachments,
                    ];
                });

            $items = $items->merge($schedules);
        }

        if (in_array($filter, ['all', 'tugas'], true)) {
            if ($classIds->isNotEmpty()) {
                $tasks = Task::whereIn('class_id', $classIds)
                    ->whereBetween('due_date', [$start, $end])
                    ->with([
                        'classroom:id,name,class_code',
                        'attachments',
                        'completions' => fn ($q) => $q->where('user_id', $userId),
                    ])
                    ->get()
                    ->map(function (Task $t) {
                        $completion = $t->completions->first();

                        return [
                            'item_type' => 'Task',
                            'sub_category' => 'tugas_kelas',
                            'item_id' => $t->id,
                            'class_id' => $t->class_id,
                            'class_name' => $t->classroom?->name,
                            'workspace_id' => null,
                            'workspace_name' => null,
                            'title' => $t->title,
                            'location' => null,
                            'event_time' => $t->due_date?->toIso8601String(),
                            'end_time' => null,
                            'user_status' => $completion?->status ?? 'todo',
                            'attachments' => $t->attachments,
                        ];
                    });

                $items = $items->merge($tasks);
            }

            $workspaceTasks = WorkspaceTask::where('assignee_id', $userId)
                ->whereBetween('due_date', [$start, $end])
                ->when($classId, fn ($q) => $q->whereHas('workspace', fn ($w) => $w->where('class_id', $classId)))
                ->with(['workspace:id,class_id,name', 'workspace.classroom:id,name,class_code', 'attachments'])
                ->get()
                ->map(fn (WorkspaceTask $wt) => [
                    'item_type' => 'WorkspaceTask',
                    'sub_category' => 'tugas_kelompok',
                    'item_id' => $wt->id,
                    'class_id' => $wt->workspace?->class_id,
                    'class_name' => $wt->workspace?->classroom?->name,
                    'workspace_id' => $wt->workspace_id,
                    'workspace_name' => $wt->workspace?->name,
                    'title' => $wt->title,
                    'location' => null,
                    'event_time' => $wt->due_date?->toIso8601String(),
                    'end_time' => null,
                    'user_status' => match ($wt->status) {
                        'Done' => 'done',
                        'In Progress' => 'in_progress',
                        default => 'todo',
                    },
                    'attachments' => $wt->attachments,
                ]);

            $items = $items->merge($workspaceTasks);
        }

        return $items->sortBy('event_time');
    }

    private function syncScheduleReminders(Schedule $schedule): void
    {
        Reminder::where('remindable_type', 'Schedule')
            ->where('remindable_id', $schedule->id)
            ->where('is_sent', false)
            ->delete();

        $remindMins = (int) $schedule->remind_before_minutes;
        if ($remindMins <= 0 || ! $schedule->start_time) {
            return;
        }

        $remindAt = $schedule->start_time->copy()->subMinutes($remindMins);
        if (! $remindAt->isFuture()) {
            return;
        }

        $memberIds = ClassMember::where('class_id', $schedule->class_id)->pluck('user_id');
        if ($memberIds->isEmpty()) {
            return;
        }

        $now = now();
        $label = Schedule::formatReminderLabel($remindMins);

        Reminder::insert(
            $memberIds->map(fn (int $memberId) => [
                'user_id' => $memberId,
                'remindable_type' => 'Schedule',
                'remindable_id' => $schedule->id,
                'reminder_label' => $label,
                'remind_at' => $remindAt,
                'is_sent' => false,
                'attempts' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all()
        );
    }
}
