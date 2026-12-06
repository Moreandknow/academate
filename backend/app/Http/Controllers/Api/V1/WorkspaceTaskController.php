<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Reminder;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Models\WorkspaceTask;
use App\Services\PolymorphicAttachmentService;
use App\Support\DateTimeInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class WorkspaceTaskController extends Controller
{
    public function __construct(
        private readonly PolymorphicAttachmentService $attachments,
    ) {}

    public function store(Request $request, Workspace $workspace): JsonResponse
    {
        Gate::authorize('manageTasks', $workspace);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['required', 'date'],
            'weight' => ['nullable', 'integer', 'min:1', 'max:100'],
            'status' => ['nullable', Rule::in(['To Do', 'In Progress', 'Done'])],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'mimes:ppt,pptx,pdf', 'max:25600'],
            'links' => ['nullable', 'array'],
            'links.*.title' => ['required_with:links.*', 'string', 'max:255'],
            'links.*.external_url' => ['required_with:links.*', 'url', 'max:500'],
        ]);

        $assigneeId = isset($validated['assignee_id']) ? (int) $validated['assignee_id'] : null;

        if ($assigneeId !== null && ! $this->isWorkspaceMember($workspace, $assigneeId)) {
            return response()->json([
                'message' => 'Penanggung jawab (assignee) bukan anggota workspace ini.',
            ], 422);
        }

        $user = $request->user();
        $status = $validated['status'] ?? 'To Do';

        $task = DB::transaction(function () use ($request, $validated, $workspace, $user, $assigneeId, $status) {
            $task = WorkspaceTask::create([
                'workspace_id' => $workspace->id,
                'assignee_id' => $assigneeId,
                'created_by' => $user->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'due_date' => DateTimeInput::toUtc($validated['due_date'], $user),
                'weight' => $validated['weight'] ?? 1,
                'status' => $status,
                'completed_at' => $status === 'Done' ? now() : null,
            ]);

            $this->attachments->syncNewAttachments(
                $task,
                $user,
                'workspace-tasks',
                $request->file('files', []),
                $validated['links'] ?? []
            );

            if ($assigneeId !== null && $status !== 'Done') {
                $this->scheduleAssigneeReminders($task, $assigneeId);
            }

            if ($assigneeId !== null && $assigneeId !== $user->id) {
                Notification::create([
                    'user_id' => $assigneeId,
                    'category' => 'kelompok',
                    'title' => "Tugas Baru di {$workspace->name}",
                    'message' => "{$user->name} menugaskan \"{$task->title}\" kepada Anda.",
                    'notifiable_type' => 'WorkspaceTask',
                    'notifiable_id' => $task->id,
                    'is_read' => false,
                    'created_at' => now(),
                ]);
            }

            return $task;
        });

        return response()->json([
            'message' => 'Kartu tugas kelompok berhasil ditambahkan.',
            'data' => $task->load(['assignee:id,name,nim,avatar_url', 'creator:id,name,nim', 'attachments']),
        ], 201);
    }

    public function show(WorkspaceTask $workspaceTask): JsonResponse
    {
        Gate::authorize('viewKanban', $workspaceTask->workspace);

        return response()->json([
            'data' => $workspaceTask->load(['workspace:id,name,class_id', 'assignee:id,name,nim,avatar_url', 'creator:id,name,nim', 'attachments']),
        ]);
    }

    public function update(Request $request, WorkspaceTask $workspaceTask): JsonResponse
    {
        $workspace = $workspaceTask->workspace;
        Gate::authorize('manageTasks', $workspace);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['sometimes', 'required', 'date'],
            'weight' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'status' => ['sometimes', Rule::in(['To Do', 'In Progress', 'Done'])],
        ]);

        if (array_key_exists('assignee_id', $validated) && $validated['assignee_id'] !== null) {
            if (! $this->isWorkspaceMember($workspace, (int) $validated['assignee_id'])) {
                return response()->json([
                    'message' => 'Penanggung jawab (assignee) bukan anggota workspace ini.',
                ], 422);
            }
        }

        if (isset($validated['due_date'])) {
            $validated['due_date'] = DateTimeInput::toUtc($validated['due_date'], $request->user());
        }

        $previousStatus = $workspaceTask->status;
        $nextStatus = $validated['status'] ?? $previousStatus;

        if ($nextStatus === 'Done' && $previousStatus !== 'Done') {
            $validated['completed_at'] = now();
        } elseif ($nextStatus !== 'Done') {
            $validated['completed_at'] = null;
        }

        $workspaceTask->update($validated);

        if ($nextStatus === 'Done' && $previousStatus !== 'Done') {
            $this->handleTaskCompleted($workspaceTask, $request->user());
        }

        return response()->json([
            'message' => 'Kartu tugas kelompok berhasil diperbarui.',
            'data' => $workspaceTask->fresh()->load(['assignee:id,name,nim,avatar_url', 'creator:id,name,nim', 'attachments']),
        ]);
    }

    public function updateStatus(Request $request, WorkspaceTask $workspaceTask): JsonResponse
    {
        Gate::authorize('manageTasks', $workspaceTask->workspace);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['To Do', 'In Progress', 'Done'])],
        ]);

        $previousStatus = $workspaceTask->status;
        $nextStatus = $validated['status'];

        $workspaceTask->update([
            'status' => $nextStatus,
            'completed_at' => $nextStatus === 'Done'
                ? ($previousStatus === 'Done' ? $workspaceTask->completed_at : now())
                : null,
        ]);

        if ($nextStatus === 'Done' && $previousStatus !== 'Done') {
            $this->handleTaskCompleted($workspaceTask, $request->user());
        }

        return response()->json([
            'message' => 'Status kartu Kanban berhasil diperbarui.',
            'data' => $workspaceTask->fresh()->load(['assignee:id,name,nim,avatar_url', 'attachments']),
        ]);
    }

    public function destroy(WorkspaceTask $workspaceTask): JsonResponse
    {
        Gate::authorize('manageTasks', $workspaceTask->workspace);

        $this->attachments->deleteAttachments($workspaceTask);
        $workspaceTask->reminders()->delete();
        $workspaceTask->delete();

        return response()->json([
            'message' => 'Kartu tugas kelompok berhasil dihapus.',
        ]);
    }

    private function isWorkspaceMember(Workspace $workspace, int $userId): bool
    {
        return WorkspaceMember::where('workspace_id', $workspace->id)
            ->where('user_id', $userId)
            ->exists();
    }

    private function scheduleAssigneeReminders(WorkspaceTask $task, int $assigneeId): void
    {
        $now = now();
        $rows = [];

        foreach ([['H-24j', 24], ['H-3j', 3]] as [$label, $hours]) {
            $remindAt = $task->due_date->copy()->subHours($hours);
            if ($remindAt->isFuture()) {
                $rows[] = [
                    'user_id' => $assigneeId,
                    'remindable_type' => 'WorkspaceTask',
                    'remindable_id' => $task->id,
                    'reminder_label' => $label,
                    'remind_at' => $remindAt,
                    'is_sent' => false,
                    'attempts' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            Reminder::insert($rows);
        }
    }

    private function handleTaskCompleted(WorkspaceTask $task, User $actor): void
    {
        Reminder::where('remindable_type', 'WorkspaceTask')
            ->where('remindable_id', $task->id)
            ->where('is_sent', false)
            ->delete();

        $workspace = $task->workspace;
        $recipientIds = WorkspaceMember::where('workspace_id', $workspace->id)
            ->pluck('user_id')
            ->reject(fn (int $id) => $id === $actor->id);

        if ($recipientIds->isNotEmpty()) {
            $now = now();
            Notification::insert(
                $recipientIds->map(fn (int $recipientId) => [
                    'user_id' => $recipientId,
                    'category' => 'kelompok',
                    'title' => "{$actor->name} menyelesaikan tugas di {$workspace->name}",
                    'message' => "{$task->title} dipindahkan ke Selesai",
                    'notifiable_type' => 'WorkspaceTask',
                    'notifiable_id' => $task->id,
                    'is_read' => false,
                    'created_at' => $now,
                ])->all()
            );
        }
    }
}
