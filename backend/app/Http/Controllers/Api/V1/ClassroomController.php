<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassMember;
use App\Models\Classroom;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClassroomController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $filter = $request->query('filter', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = $user->classes()
            ->withCount(['classMembers as members_count', 'materials', 'tasks', 'schedules', 'workspaces'])
            ->orderByDesc('classes.updated_at');

        match ($filter) {
            'owner' => $query->wherePivot('role', 'owner')->wherePivot('is_archived', false)->where('classes.is_archived', false),
            'member' => $query->wherePivot('role', 'member')->wherePivot('is_archived', false)->where('classes.is_archived', false),
            'archived' => $query->where(function ($q) {
                $q->where('class_members.is_archived', true)
                    ->orWhere('classes.is_archived', true);
            }),
            default => $query->wherePivot('is_archived', false)->where('classes.is_archived', false),
        };

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('classes.name', 'like', "%{$search}%")
                    ->orWhere('classes.lecturer_name', 'like', "%{$search}%")
                    ->orWhere('classes.class_code', 'like', "%{$search}%");
            });
        }

        $classrooms = $query->get()->map(fn (Classroom $classroom) => [
            'id' => $classroom->id,
            'name' => $classroom->name,
            'lecturer_name' => $classroom->lecturer_name,
            'default_location' => $classroom->default_location,
            'semester' => $classroom->semester,
            'schedule_summary' => $classroom->schedule_summary,
            'description' => $classroom->description,
            'class_code' => $classroom->class_code,
            'owner_id' => $classroom->owner_id,
            'is_archived' => (bool) ($classroom->is_archived || $classroom->pivot->is_archived),
            'my_role' => $classroom->pivot->role,
            'joined_at' => $classroom->pivot->joined_at,
            'members_count' => $classroom->members_count,
            'materials_count' => $classroom->materials_count,
            'tasks_count' => $classroom->tasks_count,
            'schedules_count' => $classroom->schedules_count,
            'workspaces_count' => $classroom->workspaces_count,
            'created_at' => $classroom->created_at,
            'updated_at' => $classroom->updated_at,
        ]);

        $allClasses = $user->classes()->get(['classes.id', 'classes.is_archived']);
        $counts = [
            'all' => $allClasses->filter(fn ($c) => ! $c->is_archived && ! $c->pivot->is_archived)->count(),
            'owner' => $allClasses->filter(fn ($c) => $c->pivot->role === 'owner' && ! $c->is_archived && ! $c->pivot->is_archived)->count(),
            'member' => $allClasses->filter(fn ($c) => $c->pivot->role === 'member' && ! $c->is_archived && ! $c->pivot->is_archived)->count(),
            'archived' => $allClasses->filter(fn ($c) => $c->is_archived || $c->pivot->is_archived)->count(),
        ];

        return response()->json([
            'data' => $classrooms,
            'counts' => $counts,
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:15'],
        ]);

        $code = strtoupper(trim($validated['code']));
        $classroom = Classroom::whereRaw('UPPER(class_code) = ?', [$code])
            ->withCount('classMembers as members_count')
            ->first();

        if (! $classroom) {
            return response()->json([
                'message' => 'Kode undangan kelas tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'lecturer_name' => $classroom->lecturer_name,
                'semester' => $classroom->semester,
                'class_code' => $classroom->class_code,
                'members_count' => $classroom->members_count,
                'already_joined' => $request->user()->isClassMember($classroom),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'lecturer_name' => ['required', 'string', 'max:255'],
            'default_location' => ['nullable', 'string', 'max:255'],
            'semester' => ['nullable', 'string', 'max:100'],
            'schedule_summary' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'class_code' => ['nullable', 'string', 'max:15', 'unique:classes,class_code'],
        ]);

        $user = $request->user();
        $code = isset($validated['class_code'])
            ? strtoupper(trim($validated['class_code']))
            : $this->generateUniqueCode();

        $classroom = DB::transaction(function () use ($validated, $user, $code) {
            $classroom = Classroom::create([
                'name' => $validated['name'],
                'lecturer_name' => $validated['lecturer_name'],
                'default_location' => $validated['default_location'] ?? null,
                'semester' => $validated['semester'] ?? 'Ganjil 2026/2027',
                'schedule_summary' => $validated['schedule_summary'] ?? null,
                'description' => $validated['description'] ?? null,
                'class_code' => $code,
                'owner_id' => $user->id,
                'is_archived' => false,
            ]);

            ClassMember::firstOrCreate(
                ['class_id' => $classroom->id, 'user_id' => $user->id],
                ['role' => 'owner', 'is_archived' => false, 'joined_at' => now()]
            );

            return $classroom;
        });

        return response()->json([
            'message' => 'Ruang kelas berhasil dibuat.',
            'data' => $classroom->loadCount(['classMembers as members_count', 'materials']),
        ], 201);
    }

    public function join(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'class_code' => ['required', 'string', 'max:15'],
        ]);

        $user = $request->user();
        $code = strtoupper(trim($validated['class_code']));

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            try {
                DB::select('CALL sp_join_class(?, ?)', [$user->id, $code]);
            } catch (QueryException $e) {
                if (str_contains($e->getMessage(), 'Kode undangan kelas tidak ditemukan')) {
                    return response()->json([
                        'message' => 'Kode undangan kelas tidak ditemukan.',
                    ], 404);
                }
                throw $e;
            }

            $classroom = Classroom::where('class_code', $code)
                ->withCount(['classMembers as members_count', 'materials'])
                ->firstOrFail();
        } else {
            $classroom = Classroom::whereRaw('UPPER(class_code) = ?', [$code])->first();

            if (! $classroom) {
                return response()->json([
                    'message' => 'Kode undangan kelas tidak ditemukan.',
                ], 404);
            }

            ClassMember::firstOrCreate(
                ['class_id' => $classroom->id, 'user_id' => $user->id],
                ['role' => 'member', 'is_archived' => false, 'joined_at' => now()]
            );

            $classroom->loadCount(['classMembers as members_count', 'materials']);
        }

        return response()->json([
            'message' => 'Berhasil bergabung ke ruang kelas.',
            'data' => [
                'classroom' => $classroom,
                'my_role' => $user->classRole($classroom),
            ],
        ]);
    }

    public function show(Request $request, Classroom $classroom): JsonResponse
    {
        return $this->summary($request, $classroom);
    }

    public function summary(Request $request, Classroom $classroom): JsonResponse
    {
        Gate::authorize('view', $classroom);

        $user = $request->user();
        $classroom->loadCount(['classMembers as members_count', 'materials', 'tasks', 'schedules', 'workspaces']);

        $materialBreakdown = $classroom->materials()
            ->selectRaw("
                COUNT(CASE WHEN material_type = 'ppt' THEN 1 END) as ppt_count,
                COUNT(CASE WHEN material_type = 'pdf' THEN 1 END) as pdf_count,
                COUNT(CASE WHEN material_type = 'link' THEN 1 END) as link_count
            ")
            ->first();

        $upcomingSchedules = $classroom->schedules()
            ->where('start_time', '>=', now()->startOfDay())
            ->orderBy('start_time')
            ->limit(5)
            ->get();

        $recentMaterials = $classroom->materials()
            ->with('uploader:id,name,nim,avatar_url')
            ->latest()
            ->limit(5)
            ->get();

        $recentTasks = $classroom->tasks()
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'classroom' => $classroom,
                'my_role' => $user->classRole($classroom),
                'material_breakdown' => [
                    'ppt' => (int) ($materialBreakdown->ppt_count ?? 0),
                    'pdf' => (int) ($materialBreakdown->pdf_count ?? 0),
                    'link' => (int) ($materialBreakdown->link_count ?? 0),
                ],
                'upcoming_schedules' => $upcomingSchedules,
                'recent_materials' => $recentMaterials,
                'recent_tasks' => $recentTasks,
            ],
        ]);
    }

    public function update(Request $request, Classroom $classroom): JsonResponse
    {
        Gate::authorize('update', $classroom);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'lecturer_name' => ['sometimes', 'required', 'string', 'max:255'],
            'default_location' => ['nullable', 'string', 'max:255'],
            'semester' => ['sometimes', 'required', 'string', 'max:100'],
            'schedule_summary' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'is_archived' => ['sometimes', 'boolean'],
            'class_code' => ['sometimes', 'required', 'string', 'max:15', Rule::unique('classes', 'class_code')->ignore($classroom->id)],
        ]);

        if (isset($validated['class_code'])) {
            $validated['class_code'] = strtoupper(trim($validated['class_code']));
        }

        $classroom->update($validated);

        return response()->json([
            'message' => 'Informasi kelas berhasil diperbarui.',
            'data' => $classroom->fresh(),
        ]);
    }

    public function regenerateCode(Classroom $classroom): JsonResponse
    {
        Gate::authorize('regenerateCode', $classroom);

        $classroom->update([
            'class_code' => $this->generateUniqueCode(),
        ]);

        return response()->json([
            'message' => 'Kode undangan kelas berhasil diacak ulang.',
            'data' => [
                'class_code' => $classroom->class_code,
            ],
        ]);
    }

    public function toggleArchive(Request $request, Classroom $classroom): JsonResponse
    {
        Gate::authorize('view', $classroom);

        $membership = ClassMember::where('class_id', $classroom->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $nextState = $request->has('is_archived')
            ? $request->boolean('is_archived')
            : ! $membership->is_archived;

        $membership->update(['is_archived' => $nextState]);

        return response()->json([
            'message' => $nextState ? 'Kelas dipindahkan ke arsip.' : 'Kelas dikembalikan dari arsip.',
            'data' => [
                'is_archived' => $nextState,
            ],
        ]);
    }

    public function destroy(Classroom $classroom): JsonResponse
    {
        Gate::authorize('delete', $classroom);

        $classroom->delete();

        return response()->json([
            'message' => 'Ruang kelas berhasil dihapus.',
        ]);
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = strtoupper(Str::random(3)) . '-' . random_int(1000, 9999);
        } while (Classroom::where('class_code', $code)->exists());

        return $code;
    }
}
