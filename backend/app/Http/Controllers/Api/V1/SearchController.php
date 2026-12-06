<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassMaterial;
use App\Models\ClassMember;
use App\Models\Note;
use App\Models\Task;
use App\Models\WorkspaceTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', Rule::in(['all', 'classes', 'materials', 'tasks', 'notes'])],
        ]);

        $user = $request->user();
        $q = trim((string) ($validated['q'] ?? ''));
        $tab = $validated['tab'] ?? 'all';

        if ($q === '') {
            return response()->json([
                'data' => [
                    'classes' => [],
                    'materials' => [],
                    'tasks' => [],
                    'notes' => [],
                    'counts' => ['all' => 0, 'classes' => 0, 'materials' => 0, 'tasks' => 0, 'notes' => 0],
                ],
            ]);
        }

        $classIds = ClassMember::where('user_id', $user->id)->pluck('class_id');

        $classes = $user->classes()
            ->where(function ($sub) use ($q) {
                $sub->where('classes.name', 'like', "%{$q}%")
                    ->orWhere('classes.lecturer_name', 'like', "%{$q}%")
                    ->orWhere('classes.class_code', 'like', "%{$q}%");
            })
            ->limit(10)
            ->get(['classes.id', 'classes.name', 'classes.lecturer_name', 'classes.class_code', 'classes.semester']);

        $materials = $classIds->isNotEmpty()
            ? ClassMaterial::whereIn('class_id', $classIds)
                ->where(function ($sub) use ($q) {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('topic', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%")
                        ->orWhere('file_name', 'like', "%{$q}%");
                })
                ->with('classroom:id,name,class_code')
                ->limit(10)
                ->get()
            : collect();

        $classTasks = $classIds->isNotEmpty()
            ? Task::whereIn('class_id', $classIds)
                ->where(function ($sub) use ($q) {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%");
                })
                ->with('classroom:id,name,class_code')
                ->limit(10)
                ->get()
                ->map(fn (Task $t) => [
                    'item_type' => 'Task',
                    'id' => $t->id,
                    'class_id' => $t->class_id,
                    'class_name' => $t->classroom?->name,
                    'title' => $t->title,
                    'due_date' => $t->due_date?->toIso8601String(),
                ])
            : collect();

        $groupTasks = WorkspaceTask::where('assignee_id', $user->id)
            ->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            })
            ->with('workspace:id,name,class_id')
            ->limit(10)
            ->get()
            ->map(fn (WorkspaceTask $wt) => [
                'item_type' => 'WorkspaceTask',
                'id' => $wt->id,
                'workspace_id' => $wt->workspace_id,
                'workspace_name' => $wt->workspace?->name,
                'title' => $wt->title,
                'due_date' => $wt->due_date?->toIso8601String(),
            ]);

        $tasks = $classTasks->merge($groupTasks)->values();

        $notes = Note::where(function ($scope) use ($user, $classIds) {
            $scope->where('user_id', $user->id)
                ->orWhere(fn ($shared) => $shared->where('is_shared', true)->whereIn('class_id', $classIds));
        })
            ->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('content', 'like', "%{$q}%")
                    ->orWhere('category_label', 'like', "%{$q}%");
            })
            ->with('classroom:id,name,class_code')
            ->limit(10)
            ->get(['id', 'user_id', 'class_id', 'category_label', 'title', 'is_shared', 'updated_at']);

        $counts = [
            'all' => $classes->count() + $materials->count() + $tasks->count() + $notes->count(),
            'classes' => $classes->count(),
            'materials' => $materials->count(),
            'tasks' => $tasks->count(),
            'notes' => $notes->count(),
        ];

        return response()->json([
            'data' => [
                'classes' => in_array($tab, ['all', 'classes'], true) ? $classes : [],
                'materials' => in_array($tab, ['all', 'materials'], true) ? $materials : [],
                'tasks' => in_array($tab, ['all', 'tasks'], true) ? $tasks : [],
                'notes' => in_array($tab, ['all', 'notes'], true) ? $notes : [],
                'counts' => $counts,
            ],
        ]);
    }
}
