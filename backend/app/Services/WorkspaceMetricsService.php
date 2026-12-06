<?php

namespace App\Services;

use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Models\WorkspaceTask;

class WorkspaceMetricsService
{
    /**
     * @return array<string, int|float>
     */
    public function statusSummary(Workspace $workspace): array
    {
        $tasks = $workspace->relationLoaded('tasks')
            ? $workspace->tasks
            : $workspace->tasks()->get(['id', 'status', 'weight']);

        $todo = $tasks->where('status', 'To Do');
        $inProgress = $tasks->where('status', 'In Progress');
        $done = $tasks->where('status', 'Done');

        $todoWeight = (int) $todo->sum('weight');
        $inProgressWeight = (int) $inProgress->sum('weight');
        $doneWeight = (int) $done->sum('weight');
        $totalWeight = $todoWeight + $inProgressWeight + $doneWeight;

        return [
            'todo_count' => $todo->count(),
            'todo_weight' => $todoWeight,
            'in_progress_count' => $inProgress->count(),
            'in_progress_weight' => $inProgressWeight,
            'done_count' => $done->count(),
            'done_weight' => $doneWeight,
            'total_weight' => $totalWeight,
            'progress_pct' => $totalWeight > 0 ? (int) round(($doneWeight / $totalWeight) * 100) : 0,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function contributions(Workspace $workspace): array
    {
        $members = WorkspaceMember::where('workspace_id', $workspace->id)
            ->with('user:id,name,nim,avatar_url')
            ->get();

        $tasks = $workspace->relationLoaded('tasks')
            ? $workspace->tasks
            : $workspace->tasks()->get(['id', 'assignee_id', 'status', 'weight']);

        $totalDoneWeight = (int) $tasks->where('status', 'Done')->sum('weight');

        return $members->map(function (WorkspaceMember $member) use ($tasks, $totalDoneWeight) {
            $memberTasks = $tasks->where('assignee_id', $member->user_id);
            $doneTasks = $memberTasks->where('status', 'Done');
            $doneWeight = (int) $doneTasks->sum('weight');

            return [
                'user_id' => $member->user_id,
                'user_name' => $member->user?->name,
                'user_nim' => $member->user?->nim,
                'avatar_url' => $member->user?->avatar_url,
                'member_role' => $member->role,
                'done_weight' => $doneWeight,
                'done_tasks_count' => $doneTasks->count(),
                'in_progress_tasks_count' => $memberTasks->where('status', 'In Progress')->count(),
                'todo_tasks_count' => $memberTasks->where('status', 'To Do')->count(),
                'total_done_weight' => $totalDoneWeight,
                'contribution_pct' => $totalDoneWeight > 0
                    ? round(($doneWeight / $totalDoneWeight) * 100, 1)
                    : 0.0,
            ];
        })
            ->sortBy([
                ['contribution_pct', 'desc'],
                ['in_progress_tasks_count', 'desc'],
                ['user_name', 'asc'],
            ])
            ->values()
            ->all();
    }
}
