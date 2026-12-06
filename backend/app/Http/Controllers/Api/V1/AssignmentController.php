<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Notification;
use App\Models\Reminder;
use App\Models\Task;
use App\Models\TaskCompletion;
use App\Models\WorkspaceTask;
use App\Services\PolymorphicAttachmentService;
use App\Support\DateTimeInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    public function __construct(
        private readonly PolymorphicAttachmentService $attachments,
    ) {}

    public function classroomIndex(Request $request, Classroom $classroom): JsonResponse
    {
        Gate::authorize('view', $classroom);

        $user = $request->user();
        $filter = $request->query('filter', 'all');
        $totalMembers = ClassMember::where('class_id', $classroom->id)->count();

        $allTasks = $classroom->tasks()
            ->with([
                'attachments',
                'completions' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->withCount([
                'completions as completed_members' => fn ($q) => $q->where('status', 'done'),
            ])
            ->orderBy('due_date')
            ->get()
            ->map(function (Task $task) use ($totalMembers) {
                $completion = $task->completions->first();
                $myStatus = $completion?->status ?? 'todo';

                return [
                    'id' => $task->id,
                    'class_id' => $task->class_id,
                    'created_by' => $task->created_by,
                    'title' => $task->title,
                    'description' => $task->description,
                    'due_date' => $task->due_date?->toIso8601String(),
                    'remind_h24' => $task->remind_h24,
                    'remind_h3' => $task->remind_h3,
                    'my_status' => $myStatus,
                    'personal_note' => $completion?->personal_note,
                    'completed_members' => (int) $task->completed_members,
                    'total_members' => $totalMembers,
                    'attachments' => $task->attachments,
                ];
            });

        $tasks = $allTasks
            ->filter(fn (array $item) => match ($filter) {
                'active' => $item['my_status'] !== 'done',
                'done' => $item['my_status'] === 'done',
                default => true,
            })
            ->values();

        return response()->json([
            'data' => $tasks,
            'counts' => [
                'all' => $allTasks->count(),
                'active' => $allTasks->where('my_status', '!=', 'done')->count(),
                'done' => $allTasks->where('my_status', 'done')->count(),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $tab = $request->query('tab', 'all');
        $classId = $request->query('class_id');
        $search = trim((string) $request->query('search', ''));

        $classIds = ClassMember::where('user_id', $user->id)
            ->when($classId, fn ($q) => $q->where('class_id', (int) $classId))
            ->pluck('class_id');

        $classTasks = collect();
        if ($classIds->isNotEmpty()) {
            $classTasks = Task::whereIn('class_id', $classIds)
                ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                }))
                ->with([
                    'classroom:id,name,class_code',
                    'attachments',
                    'completions' => fn ($q) => $q->where('user_id', $user->id),
                ])
                ->get()
                ->map(function (Task $task) {
                    $completion = $task->completions->first();

                    return [
                        'item_type' => 'Task',
                        'id' => $task->id,
                        'class_id' => $task->class_id,
                        'class_name' => $task->classroom?->name,
                        'workspace_id' => null,
                        'workspace_name' => null,
                        'title' => $task->title,
                        'description' => $task->description,
                        'due_date' => $task->due_date?->toIso8601String(),
                        'my_status' => $completion?->status ?? 'todo',
                        'personal_note' => $completion?->personal_note,
                        'started_at' => $completion?->started_at?->toIso8601String(),
                        'completed_at' => $completion?->completed_at?->toIso8601String(),
                        'remind_h24' => $task->remind_h24,
                        'remind_h3' => $task->remind_h3,
                        'attachments' => $task->attachments,
                    ];
                });
        }

        $groupTasks = WorkspaceTask::where('assignee_id', $user->id)
            ->when($classId, fn ($q) => $q->whereHas('workspace', fn ($w) => $w->where('class_id', (int) $classId)))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->with(['workspace:id,class_id,name', 'workspace.classroom:id,name,class_code', 'attachments'])
            ->get()
            ->map(fn (WorkspaceTask $wt) => [
                'item_type' => 'WorkspaceTask',
                'id' => $wt->id,
                'class_id' => $wt->workspace?->class_id,
                'class_name' => $wt->workspace?->classroom?->name,
                'workspace_id' => $wt->workspace_id,
                'workspace_name' => $wt->workspace?->name,
                'title' => $wt->title,
                'description' => $wt->description,
                'due_date' => $wt->due_date?->toIso8601String(),
                'my_status' => match ($wt->status) {
                    'Done' => 'done',
                    'In Progress' => 'in_progress',
                    default => 'todo',
                },
                'weight' => $wt->weight,
                'completed_at' => $wt->completed_at?->toIso8601String(),
                'attachments' => $wt->attachments,
            ]);

        $allItems = $classTasks->merge($groupTasks);

        $filtered = $allItems->filter(fn (array $item) => match ($tab) {
            'active' => $item['my_status'] !== 'done',
            'class' => $item['item_type'] === 'Task',
            'group' => $item['item_type'] === 'WorkspaceTask',
            'done' => $item['my_status'] === 'done',
            default => true,
        })->sortBy('due_date')->values();

        return response()->json([
            'data' => $filtered,
            'counts' => [
                'all' => $allItems->count(),
                'active' => $allItems->where('my_status', '!=', 'done')->count(),
                'class' => $classTasks->count(),
                'group' => $groupTasks->count(),
                'done' => $allItems->where('my_status', 'done')->count(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => ['required', 'date'],
            'remind_h24' => ['nullable', 'boolean'],
            'remind_h3' => ['nullable', 'boolean'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'mimes:ppt,pptx,pdf', 'max:25600'],
            'links' => ['nullable', 'array'],
            'links.*.title' => ['required_with:links.*', 'string', 'max:255'],
            'links.*.external_url' => ['required_with:links.*', 'url', 'max:500'],
        ]);

        $classroom = Classroom::findOrFail($validated['class_id']);
        Gate::authorize('createTask', $classroom);

        $user = $request->user();
        $remindH24 = $validated['remind_h24'] ?? true;
        $remindH3 = $validated['remind_h3'] ?? true;

        $task = DB::transaction(function () use ($request, $validated, $classroom, $user, $remindH24, $remindH3) {
            $task = Task::create([
                'class_id' => $classroom->id,
                'created_by' => $user->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'due_date' => DateTimeInput::toUtc($validated['due_date'], $user),
                'remind_h24' => $remindH24,
                'remind_h3' => $remindH3,
            ]);

            $this->attachments->syncNewAttachments(
                $task,
                $user,
                'tasks',
                $request->file('files', []),
                $validated['links'] ?? []
            );

            $memberIds = ClassMember::where('class_id', $classroom->id)->pluck('user_id');
            $now = now();
            $reminderRows = [];

            $offsets = array_filter([
                $remindH24 ? ['label' => 'H-24j', 'hours' => 24] : null,
                $remindH3 ? ['label' => 'H-3j', 'hours' => 3] : null,
            ]);

            foreach ($offsets as $offset) {
                $remindAt = $task->due_date->copy()->subHours($offset['hours']);
                if ($remindAt->isFuture()) {
                    foreach ($memberIds as $memberId) {
                        $reminderRows[] = [
                            'user_id' => $memberId,
                            'remindable_type' => 'Task',
                            'remindable_id' => $task->id,
                            'reminder_label' => $offset['label'],
                            'remind_at' => $remindAt,
                            'is_sent' => false,
                            'attempts' => 0,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }

            if ($reminderRows !== []) {
                Reminder::insert($reminderRows);
            }

            $recipientIds = $memberIds->reject(fn (int $id) => $id === $user->id);
            if ($recipientIds->isNotEmpty()) {
                Notification::insert(
                    $recipientIds->map(fn (int $recipientId) => [
                        'user_id' => $recipientId,
                        'category' => 'tenggat',
                        'title' => "Tugas Baru: {$task->title}",
                        'message' => "{$classroom->name} • Tenggat ".$task->due_date->format('d M Y H:i'),
                        'notifiable_type' => 'Task',
                        'notifiable_id' => $task->id,
                        'is_read' => false,
                        'created_at' => $now,
                    ])->all()
                );
            }

            return $task;
        });

        return response()->json([
            'message' => 'Tugas kelas berhasil dibuat.',
            'data' => $task->load(['classroom:id,name,class_code', 'attachments']),
        ], 201);
    }

    public function show(Request $request, Task $task): JsonResponse
    {
        Gate::authorize('view', $task);

        $user = $request->user();
        $completion = TaskCompletion::where('task_id', $task->id)
            ->where('user_id', $user->id)
            ->first();

        $totalMembers = ClassMember::where('class_id', $task->class_id)->count();
        $completedMembers = TaskCompletion::where('task_id', $task->id)
            ->where('status', 'done')
            ->count();

        $reminders = $task->reminders()
            ->where('user_id', $user->id)
            ->orderBy('remind_at')
            ->get(['id', 'reminder_label', 'remind_at', 'is_sent', 'sent_at']);

        return response()->json([
            'data' => [
                'task' => $task->load(['classroom:id,name,class_code', 'creator:id,name,nim', 'attachments']),
                'my_completion' => [
                    'status' => $completion?->status ?? 'todo',
                    'personal_note' => $completion?->personal_note,
                    'started_at' => $completion?->started_at?->toIso8601String(),
                    'completed_at' => $completion?->completed_at?->toIso8601String(),
                ],
                'progress' => [
                    'completed_members' => $completedMembers,
                    'total_members' => $totalMembers,
                ],
                'reminders' => $reminders,
            ],
        ]);
    }

    public function update(Request $request, Task $task): JsonResponse
    {
        Gate::authorize('update', $task);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => ['sometimes', 'required', 'date'],
            'remind_h24' => ['sometimes', 'boolean'],
            'remind_h3' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['due_date'])) {
            $validated['due_date'] = DateTimeInput::toUtc($validated['due_date'], $request->user());
        }

        $task->update($validated);

        return response()->json([
            'message' => 'Tugas kelas berhasil diperbarui.',
            'data' => $task->fresh()->load(['classroom:id,name,class_code', 'attachments']),
        ]);
    }

    public function updateProgress(Request $request, Task $task): JsonResponse
    {
        Gate::authorize('view', $task);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['todo', 'in_progress', 'done'])],
            'personal_note' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $existing = DB::table('task_completions')
            ->where('task_id', $task->id)
            ->where('user_id', $user->id)
            ->first();

        $now = now();
        $status = $validated['status'];
        $startedAt = $existing?->started_at;
        $completedAt = $existing?->completed_at;

        if ($status === 'in_progress') {
            $startedAt = $startedAt ?? $now;
            $completedAt = null;
        } elseif ($status === 'done') {
            $startedAt = $startedAt ?? $now;
            $completedAt = $existing && $existing->status === 'done' ? $completedAt : $now;
        } else {
            $completedAt = null;
        }

        $payload = [
            'status' => $status,
            'started_at' => $startedAt,
            'completed_at' => $completedAt,
            'updated_at' => $now,
        ];

        if (array_key_exists('personal_note', $validated)) {
            $payload['personal_note'] = $validated['personal_note'];
        }

        DB::table('task_completions')->updateOrInsert(
            ['task_id' => $task->id, 'user_id' => $user->id],
            $payload
        );

        if ($status === 'done') {
            Reminder::where('user_id', $user->id)
                ->where('remindable_type', 'Task')
                ->where('remindable_id', $task->id)
                ->where('is_sent', false)
                ->delete();
        }

        $updated = TaskCompletion::where('task_id', $task->id)
            ->where('user_id', $user->id)
            ->first();

        return response()->json([
            'message' => 'Progres tugas berhasil diperbarui.',
            'data' => [
                'task_id' => $task->id,
                'user_id' => $user->id,
                'status' => $updated->status,
                'personal_note' => $updated->personal_note,
                'started_at' => $updated->started_at?->toIso8601String(),
                'completed_at' => $updated->completed_at?->toIso8601String(),
            ],
        ]);
    }

    public function destroy(Task $task): JsonResponse
    {
        Gate::authorize('delete', $task);

        $this->attachments->deleteAttachments($task);
        $task->reminders()->delete();
        $task->delete();

        return response()->json([
            'message' => 'Tugas kelas berhasil dihapus.',
        ]);
    }
}
