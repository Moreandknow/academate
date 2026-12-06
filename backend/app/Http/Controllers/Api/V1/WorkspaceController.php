<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Notification;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Models\WorkspaceTask;
use App\Services\PolymorphicAttachmentService;
use App\Services\WorkspaceMetricsService;
use App\Support\DateTimeInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class WorkspaceController extends Controller
{
    public function __construct(
        private readonly WorkspaceMetricsService $metrics,
        private readonly PolymorphicAttachmentService $attachments,
    ) {}

    public function classroomGroups(Request $request, Classroom $classroom): JsonResponse
    {
        Gate::authorize('view', $classroom);

        $user = $request->user();
        $workspaces = $classroom->workspaces()
            ->with([
                'tasks:id,workspace_id,assignee_id,status,weight',
                'workspaceMembers.user:id,name,nim,avatar_url',
            ])
            ->withCount('workspaceMembers as members_count')
            ->latest()
            ->get()
            ->map(function (Workspace $workspace) use ($user) {
                $membership = $workspace->workspaceMembers->firstWhere('user_id', $user->id);
                $leader = $workspace->workspaceMembers->firstWhere('role', 'leader');
                $summary = $this->metrics->statusSummary($workspace);

                return [
                    'id' => $workspace->id,
                    'class_id' => $workspace->class_id,
                    'name' => $workspace->name,
                    'description' => $workspace->description,
                    'due_date' => $workspace->due_date?->toIso8601String(),
                    'is_private' => $workspace->is_private,
                    'is_member' => $membership !== null,
                    'my_role' => $membership?->role,
                    'members_count' => $workspace->members_count,
                    'leader' => $leader?->user,
                    'summary' => $summary,
                ];
            });

        return response()->json([
            'data' => $workspaces,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $classId = $request->query('class_id');
        $search = trim((string) $request->query('search', ''));

        $workspaces = $user->workspaces()
            ->when($classId, fn ($q) => $q->where('workspaces.class_id', (int) $classId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('workspaces.name', 'like', "%{$search}%")
                    ->orWhere('workspaces.description', 'like', "%{$search}%");
            }))
            ->with([
                'classroom:id,name,class_code',
                'tasks:id,workspace_id,assignee_id,status,weight',
            ])
            ->withCount('workspaceMembers as members_count')
            ->orderByRaw('CASE WHEN workspaces.due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('workspaces.due_date')
            ->get();

        $items = $workspaces->map(function (Workspace $workspace) {
            $summary = $this->metrics->statusSummary($workspace);
            $contributions = $this->metrics->contributions($workspace);

            return [
                'id' => $workspace->id,
                'class_id' => $workspace->class_id,
                'classroom' => $workspace->classroom,
                'name' => $workspace->name,
                'description' => $workspace->description,
                'due_date' => $workspace->due_date?->toIso8601String(),
                'is_private' => $workspace->is_private,
                'my_role' => $workspace->pivot->role,
                'members_count' => $workspace->members_count,
                'summary' => $summary,
                'contributions' => $contributions,
            ];
        });

        $assignedTasks = WorkspaceTask::where('assignee_id', $user->id)
            ->whereIn('workspace_id', $workspaces->pluck('id'))
            ->get(['id', 'status']);

        $avgProgress = $items->isNotEmpty()
            ? (int) round($items->avg(fn (array $item) => $item['summary']['progress_pct']))
            : 0;

        return response()->json([
            'data' => [
                'kpi' => [
                    'active_workspaces_count' => $items->count(),
                    'avg_progress_pct' => $avgProgress,
                    'assigned_tasks_count' => $assignedTasks->count(),
                    'completed_tasks_count' => $assignedTasks->where('status', 'Done')->count(),
                    'in_progress_tasks_count' => $assignedTasks->where('status', 'In Progress')->count(),
                    'todo_tasks_count' => $assignedTasks->where('status', 'To Do')->count(),
                ],
                'workspaces' => $items->values(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
            'is_private' => ['nullable', 'boolean'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ]);

        $classroom = Classroom::findOrFail($validated['class_id']);
        Gate::authorize('view', $classroom);

        $user = $request->user();
        $invitedIds = collect($validated['member_ids'] ?? [])
            ->reject(fn (int $id) => $id === $user->id)
            ->values();

        if ($invitedIds->isNotEmpty()) {
            $validMemberCount = ClassMember::where('class_id', $classroom->id)
                ->whereIn('user_id', $invitedIds)
                ->count();

            if ($validMemberCount !== $invitedIds->count()) {
                return response()->json([
                    'message' => 'Semua anggota yang diundang harus tergabung di ruang kelas yang sama.',
                ], 422);
            }
        }

        $workspace = DB::transaction(function () use ($validated, $classroom, $user, $invitedIds) {
            $workspace = Workspace::create([
                'class_id' => $classroom->id,
                'created_by' => $user->id,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'due_date' => isset($validated['due_date']) ? DateTimeInput::toUtc($validated['due_date'], $user) : null,
                'is_private' => $validated['is_private'] ?? true,
            ]);

            WorkspaceMember::firstOrCreate(
                ['workspace_id' => $workspace->id, 'user_id' => $user->id],
                ['role' => 'leader', 'joined_at' => now()]
            );

            $now = now();
            foreach ($invitedIds as $memberId) {
                WorkspaceMember::firstOrCreate(
                    ['workspace_id' => $workspace->id, 'user_id' => $memberId],
                    ['role' => 'member', 'joined_at' => $now]
                );
            }

            if ($invitedIds->isNotEmpty()) {
                Notification::insert(
                    $invitedIds->map(fn (int $memberId) => [
                        'user_id' => $memberId,
                        'category' => 'kelompok',
                        'title' => "Anda ditambahkan ke {$workspace->name}",
                        'message' => "{$user->name} mengundang Anda ke workspace kelompok di {$classroom->name}",
                        'notifiable_type' => 'Workspace',
                        'notifiable_id' => $workspace->id,
                        'is_read' => false,
                        'created_at' => $now,
                    ])->all()
                );
            }

            return $workspace;
        });

        return response()->json([
            'message' => 'Workspace kelompok berhasil dibuat.',
            'data' => $workspace->load(['classroom:id,name,class_code', 'workspaceMembers.user:id,name,nim,avatar_url']),
        ], 201);
    }

    public function show(Request $request, Workspace $workspace): JsonResponse
    {
        Gate::authorize('view', $workspace);

        $user = $request->user();
        $workspace->load([
            'classroom:id,name,class_code',
            'tasks:id,workspace_id,assignee_id,status,weight',
        ]);

        return response()->json([
            'data' => [
                'workspace' => $workspace->makeHidden('tasks'),
                'my_role' => $user->workspaceRole($workspace),
                'summary' => $this->metrics->statusSummary($workspace),
                'contributions' => $this->metrics->contributions($workspace),
            ],
        ]);
    }

    public function kanban(Request $request, Workspace $workspace): JsonResponse
    {
        Gate::authorize('viewKanban', $workspace);

        $user = $request->user();
        $workspace->load([
            'classroom:id,name,class_code',
            'workspaceMembers.user:id,name,nim,study_program,avatar_url',
            'tasks' => fn ($q) => $q->with(['assignee:id,name,nim,avatar_url', 'creator:id,name,nim', 'attachments'])->orderBy('due_date'),
        ]);

        $grouped = [
            'To Do' => $workspace->tasks->where('status', 'To Do')->values(),
            'In Progress' => $workspace->tasks->where('status', 'In Progress')->values(),
            'Done' => $workspace->tasks->where('status', 'Done')->values(),
        ];

        return response()->json([
            'data' => [
                'workspace' => [
                    'id' => $workspace->id,
                    'class_id' => $workspace->class_id,
                    'classroom' => $workspace->classroom,
                    'name' => $workspace->name,
                    'description' => $workspace->description,
                    'due_date' => $workspace->due_date?->toIso8601String(),
                    'is_private' => $workspace->is_private,
                    'my_role' => $user->workspaceRole($workspace),
                ],
                'recap' => $this->metrics->statusSummary($workspace),
                'contributions' => $this->metrics->contributions($workspace),
                'members' => $workspace->workspaceMembers->map(fn (WorkspaceMember $wm) => [
                    'user_id' => $wm->user_id,
                    'role' => $wm->role,
                    'joined_at' => $wm->joined_at,
                    'user' => $wm->user,
                ])->values(),
                'columns' => $grouped,
            ],
        ]);
    }

    public function update(Request $request, Workspace $workspace): JsonResponse
    {
        Gate::authorize('update', $workspace);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
            'is_private' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('due_date', $validated) && $validated['due_date'] !== null) {
            $validated['due_date'] = DateTimeInput::toUtc($validated['due_date'], $request->user());
        }

        $workspace->update($validated);

        return response()->json([
            'message' => 'Workspace berhasil diperbarui.',
            'data' => $workspace->fresh()->load('classroom:id,name,class_code'),
        ]);
    }

    public function destroy(Workspace $workspace): JsonResponse
    {
        Gate::authorize('delete', $workspace);

        $workspace->tasks()->each(function (WorkspaceTask $task): void {
            $this->attachments->deleteAttachments($task);
            $task->reminders()->delete();
        });

        $workspace->delete();

        return response()->json([
            'message' => 'Workspace kelompok berhasil dihapus.',
        ]);
    }

    public function members(Workspace $workspace): JsonResponse
    {
        Gate::authorize('viewKanban', $workspace);

        $members = $workspace->workspaceMembers()
            ->with('user:id,name,nim,study_program,email,avatar_url')
            ->orderByRaw("CASE WHEN role = 'leader' THEN 0 ELSE 1 END")
            ->orderBy('joined_at')
            ->get();

        return response()->json([
            'data' => $members,
        ]);
    }

    public function invitableMembers(Request $request, Workspace $workspace): JsonResponse
    {
        Gate::authorize('manageMembers', $workspace);

        $queryText = trim((string) $request->query('q', ''));
        $existingIds = $workspace->workspaceMembers()->pluck('user_id');

        $candidates = ClassMember::query()
            ->where('class_id', $workspace->class_id)
            ->whereNotIn('user_id', $existingIds)
            ->whereHas('user', function ($q) use ($queryText) {
                if ($queryText !== '') {
                    $q->where(function ($sub) use ($queryText) {
                        $sub->where('name', 'like', "%{$queryText}%")
                            ->orWhere('nim', 'like', "%{$queryText}%");
                    });
                }
            })
            ->with('user:id,name,nim,study_program,avatar_url')
            ->limit(20)
            ->get()
            ->pluck('user')
            ->values();

        return response()->json([
            'data' => $candidates,
        ]);
    }

    public function addMember(Request $request, Workspace $workspace): JsonResponse
    {
        Gate::authorize('manageMembers', $workspace);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role' => ['nullable', Rule::in(['leader', 'member'])],
        ]);

        $targetUserId = (int) $validated['user_id'];

        $inClass = ClassMember::where('class_id', $workspace->class_id)
            ->where('user_id', $targetUserId)
            ->exists();

        if (! $inClass) {
            return response()->json([
                'message' => 'Mahasiswa yang diundang harus merupakan anggota kelas ini.',
            ], 422);
        }

        $membership = WorkspaceMember::firstOrCreate(
            ['workspace_id' => $workspace->id, 'user_id' => $targetUserId],
            ['role' => $validated['role'] ?? 'member', 'joined_at' => now()]
        );

        if ($membership->wasRecentlyCreated && $targetUserId !== $request->user()->id) {
            Notification::create([
                'user_id' => $targetUserId,
                'category' => 'kelompok',
                'title' => "Anda ditambahkan ke {$workspace->name}",
                'message' => "{$request->user()->name} menambahkan Anda ke workspace kelompok.",
                'notifiable_type' => 'Workspace',
                'notifiable_id' => $workspace->id,
                'is_read' => false,
                'created_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'Anggota berhasil ditambahkan ke workspace.',
            'data' => $membership->load('user:id,name,nim,study_program,avatar_url'),
        ], $membership->wasRecentlyCreated ? 201 : 200);
    }

    public function updateMemberRole(Request $request, Workspace $workspace, User $user): JsonResponse
    {
        Gate::authorize('manageMembers', $workspace);

        $validated = $request->validate([
            'role' => ['required', Rule::in(['leader', 'member'])],
        ]);

        $membership = WorkspaceMember::where('workspace_id', $workspace->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($membership->role === 'leader' && $validated['role'] !== 'leader') {
            $leaderCount = WorkspaceMember::where('workspace_id', $workspace->id)
                ->where('role', 'leader')
                ->count();

            if ($leaderCount <= 1) {
                return response()->json([
                    'message' => 'Workspace harus memiliki minimal satu Ketua Tim.',
                ], 422);
            }
        }

        $membership->update(['role' => $validated['role']]);

        return response()->json([
            'message' => 'Peran anggota workspace berhasil diperbarui.',
            'data' => $membership,
        ]);
    }

    public function removeMember(Request $request, Workspace $workspace, User $user): JsonResponse
    {
        $authUser = $request->user();
        $isSelfLeave = $authUser->id === $user->id;

        if (! $isSelfLeave) {
            Gate::authorize('manageMembers', $workspace);
        } else {
            Gate::authorize('viewKanban', $workspace);
        }

        $membership = WorkspaceMember::where('workspace_id', $workspace->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $membership) {
            return response()->json([
                'message' => 'Pengguna bukan anggota workspace ini.',
            ], 404);
        }

        if ($membership->role === 'leader') {
            $leaderCount = WorkspaceMember::where('workspace_id', $workspace->id)
                ->where('role', 'leader')
                ->count();

            if ($leaderCount <= 1) {
                return response()->json([
                    'message' => 'Ketua Tim terakhir tidak dapat keluar atau dihapus.',
                ], 422);
            }
        }

        DB::transaction(function () use ($workspace, $user, $membership) {
            WorkspaceTask::where('workspace_id', $workspace->id)
                ->where('assignee_id', $user->id)
                ->update(['assignee_id' => null]);

            $membership->delete();
        });

        return response()->json([
            'message' => $isSelfLeave ? 'Anda berhasil keluar dari workspace.' : 'Anggota berhasil dihapus dari workspace.',
        ]);
    }
}
