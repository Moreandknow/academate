<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassMaterial;
use App\Models\ClassMember;
use App\Models\Note;
use App\Models\Notification;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\TaskCompletion;
use App\Models\Workspace;
use App\Models\WorkspaceTask;
use App\Services\WorkspaceMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly WorkspaceMetricsService $workspaceMetrics,
    ) {}

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user()->load('telegramConnection');
        $tz = $user->timezone ?: 'Asia/Jakarta';
        $todayStartUtc = now($tz)->startOfDay()->utc();
        $todayEndUtc = now($tz)->endOfDay()->utc();

        $activeClassIds = ClassMember::where('user_id', $user->id)
            ->where('is_archived', false)
            ->whereHas('classroom', fn ($q) => $q->where('is_archived', false))
            ->pluck('class_id');

        $todaySchedules = $activeClassIds->isNotEmpty()
            ? Schedule::whereIn('class_id', $activeClassIds)
                ->whereBetween('start_time', [$todayStartUtc, $todayEndUtc])
                ->with(['classroom:id,name,lecturer_name,class_code,class_type,default_location,virtual_class_url,owner_id', 'attachments'])
                ->orderBy('start_time')
                ->get()
            : collect();

        $completedTaskIds = TaskCompletion::where('user_id', $user->id)
            ->where('status', 'done')
            ->pluck('task_id');

        $activeClassTasks = $activeClassIds->isNotEmpty()
            ? Task::whereIn('class_id', $activeClassIds)
                ->whereNotIn('id', $completedTaskIds)
                ->with(['classroom:id,name,class_code', 'attachments'])
                ->orderBy('due_date')
                ->get()
                ->map(fn (Task $t) => [
                    'item_type' => 'Task',
                    'id' => $t->id,
                    'class_id' => $t->class_id,
                    'class_name' => $t->classroom?->name,
                    'workspace_id' => null,
                    'workspace_name' => null,
                    'title' => $t->title,
                    'due_date' => $t->due_date?->toIso8601String(),
                    'attachments' => $t->attachments,
                ])
            : collect();

        $activeGroupTasks = WorkspaceTask::where('assignee_id', $user->id)
            ->where('status', '!=', 'Done')
            ->with(['workspace:id,class_id,name', 'workspace.classroom:id,name,class_code', 'attachments'])
            ->orderBy('due_date')
            ->get()
            ->map(fn (WorkspaceTask $wt) => [
                'item_type' => 'WorkspaceTask',
                'id' => $wt->id,
                'class_id' => $wt->workspace?->class_id,
                'class_name' => $wt->workspace?->classroom?->name,
                'workspace_id' => $wt->workspace_id,
                'workspace_name' => $wt->workspace?->name,
                'title' => $wt->title,
                'due_date' => $wt->due_date?->toIso8601String(),
                'attachments' => $wt->attachments,
            ]);

        $upcomingDeadlines = $activeClassTasks->merge($activeGroupTasks)
            ->sortBy('due_date')
            ->values();

        $dueTodayCount = $upcomingDeadlines->filter(function (array $item) use ($todayStartUtc, $todayEndUtc) {
            if (empty($item['due_date'])) {
                return false;
            }
            $due = now()->parse($item['due_date'])->utc();

            return $due->betweenIncluded($todayStartUtc, $todayEndUtc);
        })->count();

        $workspaces = $user->workspaces()
            ->with(['classroom:id,name,class_code', 'tasks:id,workspace_id,assignee_id,status,weight'])
            ->get();

        $workspaceProgress = $workspaces->map(function (Workspace $workspace) use ($user) {
            $summary = $this->workspaceMetrics->statusSummary($workspace);
            $contributions = collect($this->workspaceMetrics->contributions($workspace));
            $mine = $contributions->firstWhere('user_id', $user->id);

            return [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'class_name' => $workspace->classroom?->name,
                'due_date' => $workspace->due_date?->toIso8601String(),
                'progress_pct' => $summary['progress_pct'],
                'my_contribution_pct' => $mine['contribution_pct'] ?? 0.0,
            ];
        });

        $avgContribution = $workspaceProgress->isNotEmpty()
            ? round((float) $workspaceProgress->avg('my_contribution_pct'), 1)
            : 0.0;

        $recentMaterials = $activeClassIds->isNotEmpty()
            ? ClassMaterial::whereIn('class_id', $activeClassIds)
                ->with(['classroom:id,name,class_code', 'uploader:id,name,avatar_url'])
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        $notesCount = Note::where('user_id', $user->id)->count();
        $materialsCount = $activeClassIds->isNotEmpty()
            ? ClassMaterial::whereIn('class_id', $activeClassIds)->count()
            : 0;
        $unreadNotificationsCount = Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'data' => [
                'sidebar_counts' => [
                    'classes_count' => $activeClassIds->count(),
                    'active_assignments_count' => $upcomingDeadlines->count(),
                    'workspaces_count' => $workspaces->count(),
                    'unread_notifications_count' => $unreadNotificationsCount,
                ],
                'kpi' => [
                    'today_schedules_count' => $todaySchedules->count(),
                    'upcoming_tasks_count' => $upcomingDeadlines->count(),
                    'due_today_count' => $dueTodayCount,
                    'workspaces_count' => $workspaces->count(),
                    'avg_contribution_pct' => $avgContribution,
                    'notes_count' => $notesCount,
                    'materials_count' => $materialsCount,
                    'notes_and_materials_count' => $notesCount + $materialsCount,
                ],
                'today_schedules' => $todaySchedules,
                'upcoming_deadlines' => $upcomingDeadlines->take(5)->values(),
                'workspace_progress' => $workspaceProgress->take(4)->values(),
                'recent_materials' => $recentMaterials,
                'telegram' => [
                    'is_connected' => $user->telegramConnection !== null,
                    'is_active' => (bool) ($user->telegramConnection?->is_active ?? false),
                    'telegram_username' => $user->telegramConnection?->telegram_username,
                ],
            ],
        ]);
    }
}
