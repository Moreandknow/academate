<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Services\RecurringScheduleService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClassroomController extends Controller
{
    public function __construct(
        private readonly RecurringScheduleService $recurringSchedules,
    ) {}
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
            'class_type' => $classroom->class_type ?: 'kuliah',
            'lecturer_name' => $classroom->lecturer_name,
            'default_location' => $classroom->default_location,
            'virtual_class_url' => $classroom->virtual_class_url,
            'semester' => $classroom->semester,
            'schedule_summary' => $classroom->schedule_summary,
            'schedule_day_of_week' => $classroom->schedule_day_of_week,
            'schedule_start_clock' => $classroom->schedule_start_clock,
            'schedule_end_clock' => $classroom->schedule_end_clock,
            'schedule_time_slot' => $classroom->schedule_time_slot,
            'semester_start_date' => $classroom->semester_start_date?->format('Y-m-d'),
            'total_meetings' => $classroom->total_meetings,
            'initial_mode' => $classroom->initial_mode,
            'initial_mode_weeks' => $classroom->initial_mode_weeks,
            'slot_config_start' => $classroom->slot_config_start,
            'slot_config_minutes' => $classroom->slot_config_minutes,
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
                'class_type' => $classroom->class_type ?: 'kuliah',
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
        $generateSchedule = $request->boolean('generate_schedule');
        $classType = $request->input('class_type', 'kuliah');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'class_type' => ['nullable', Rule::in(['kuliah', 'praktikum'])],
            'lecturer_name' => [Rule::requiredIf($classType !== 'praktikum'), 'nullable', 'string', 'max:255'],
            'default_location' => ['nullable', 'string', 'max:255'],
            'virtual_class_url' => ['nullable', 'url', 'max:500'],
            'semester' => ['nullable', 'string', 'max:100'],
            'schedule_summary' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'class_code' => ['nullable', 'string', 'max:15', 'unique:classes,class_code'],
            'generate_schedule' => ['nullable', 'boolean'],
            'schedule_day_of_week' => ['nullable', 'integer', 'between:1,7'],
            'schedule_start_clock' => ['nullable', 'date_format:H:i', Rule::requiredIf($generateSchedule)],
            'schedule_end_clock' => ['nullable', 'date_format:H:i'],
            'schedule_time_slot' => ['nullable', 'string', 'max:30'],
            'semester_start_date' => ['nullable', 'date', Rule::requiredIf($generateSchedule)],
            'total_meetings' => ['nullable', 'integer', 'between:1,32'],
            'initial_mode' => ['nullable', Rule::in(['offline', 'online', 'tbd'])],
            'initial_mode_weeks' => ['nullable', 'integer', 'between:0,32'],
            'slot_config_start' => ['nullable', 'date_format:H:i'],
            'slot_config_minutes' => ['nullable', 'integer', 'between:15,180'],
            'remind_before_minutes' => ['nullable', 'integer', 'between:0,1440'],
        ]);

        $resolvedClassType = $validated['class_type'] ?? 'kuliah';
        if ($resolvedClassType === 'praktikum') {
            $praktikumMode = $validated['initial_mode'] ?? 'offline';
            if (! in_array($praktikumMode, ['offline', 'online'], true)) {
                return response()->json([
                    'message' => 'Kelas praktikum hanya mendukung mode Offline atau Online.',
                ], 422);
            }
        }

        if (
            ! empty($validated['schedule_start_clock'])
            && ! empty($validated['schedule_end_clock'])
            && $validated['schedule_end_clock'] <= $validated['schedule_start_clock']
        ) {
            return response()->json([
                'message' => 'Jam selesai jadwal rutin harus lebih besar dari jam mulai.',
            ], 422);
        }

        $user = $request->user();
        $code = isset($validated['class_code'])
            ? strtoupper(trim($validated['class_code']))
            : $this->generateUniqueCode();

        $dayOfWeek = $validated['schedule_day_of_week'] ?? null;
        if (! $dayOfWeek && ! empty($validated['semester_start_date'])) {
            $dayOfWeek = \Carbon\Carbon::parse($validated['semester_start_date'])->dayOfWeekIso;
        }

        $summaryText = $validated['schedule_summary'] ?? null;
        if (blank($summaryText) && $dayOfWeek && ! empty($validated['schedule_start_clock'])) {
            $summaryText = $this->recurringSchedules->formatScheduleSummary(
                (int) $dayOfWeek,
                $validated['schedule_start_clock'],
                $validated['schedule_end_clock'] ?? null,
                $validated['schedule_time_slot'] ?? null,
                $user->timezone ?: 'Asia/Jakarta',
            );
        }

        if ($resolvedClassType === 'praktikum') {
            $effectiveMode = $validated['initial_mode'] ?? 'offline';
            $effectiveModeWeeks = null;
            $effectiveLecturer = null;
            $effectiveLocation = $effectiveMode === 'offline' ? ($validated['default_location'] ?? null) : null;
            $effectiveVirtualUrl = $effectiveMode === 'online' ? ($validated['virtual_class_url'] ?? null) : null;
        } else {
            $effectiveMode = $generateSchedule ? ($validated['initial_mode'] ?? 'tbd') : ($validated['initial_mode'] ?? null);
            $effectiveModeWeeks = $validated['initial_mode_weeks'] ?? null;
            $effectiveLecturer = $validated['lecturer_name'] ?? null;
            $effectiveLocation = $validated['default_location'] ?? null;
            $effectiveVirtualUrl = $validated['virtual_class_url'] ?? null;
        }

        [$classroom, $generatedCount] = DB::transaction(function () use (
            $validated,
            $user,
            $code,
            $generateSchedule,
            $dayOfWeek,
            $summaryText,
            $resolvedClassType,
            $effectiveLecturer,
            $effectiveLocation,
            $effectiveVirtualUrl,
            $effectiveMode,
            $effectiveModeWeeks
        ) {
            $classroom = Classroom::create([
                'name' => $validated['name'],
                'class_type' => $resolvedClassType,
                'lecturer_name' => $effectiveLecturer,
                'default_location' => $effectiveLocation,
                'virtual_class_url' => $effectiveVirtualUrl,
                'semester' => $validated['semester'] ?? 'Ganjil 2026/2027',
                'schedule_summary' => $summaryText,
                'schedule_day_of_week' => $dayOfWeek,
                'schedule_start_clock' => $validated['schedule_start_clock'] ?? null,
                'schedule_end_clock' => $validated['schedule_end_clock'] ?? null,
                'schedule_time_slot' => $validated['schedule_time_slot'] ?? null,
                'semester_start_date' => $validated['semester_start_date'] ?? null,
                'total_meetings' => $generateSchedule ? ($validated['total_meetings'] ?? 14) : ($validated['total_meetings'] ?? null),
                'initial_mode' => $effectiveMode,
                'initial_mode_weeks' => $effectiveModeWeeks,
                'slot_config_start' => $validated['slot_config_start'] ?? '07:30',
                'slot_config_minutes' => $validated['slot_config_minutes'] ?? 60,
                'description' => $validated['description'] ?? null,
                'class_code' => $code,
                'owner_id' => $user->id,
                'is_archived' => false,
            ]);

            ClassMember::firstOrCreate(
                ['class_id' => $classroom->id, 'user_id' => $user->id],
                ['role' => 'owner', 'is_archived' => false, 'joined_at' => now()]
            );

            $defaultRemindMins = $effectiveMode === 'online' ? 30 : 60;
            $generatedCount = $generateSchedule
                ? $this->recurringSchedules->generateForClassroom(
                    $classroom,
                    $user,
                    false,
                    (int) ($validated['remind_before_minutes'] ?? $defaultRemindMins),
                )
                : 0;

            return [$classroom, $generatedCount];
        });

        return response()->json([
            'message' => $generatedCount > 0
                ? "Ruang kelas berhasil dibuat dengan {$generatedCount} jadwal pertemuan otomatis."
                : 'Ruang kelas berhasil dibuat.',
            'data' => $classroom->loadCount(['classMembers as members_count', 'materials', 'schedules']),
            'generated_schedules_count' => $generatedCount,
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
                'schedule_mode_counts' => $this->recurringSchedules->modeCountsForClassroom($classroom),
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

    public function schedules(Request $request, Classroom $classroom): JsonResponse
    {
        Gate::authorize('view', $classroom);

        $user = $request->user();
        $scope = $request->query('scope', 'all');
        $mode = $request->query('mode');

        $query = $classroom->schedules()
            ->with(['classroom:id,name,class_code,class_type,default_location,virtual_class_url,owner_id', 'creator:id,name,nim', 'attachments'])
            ->orderBy('start_time');

        if ($scope === 'upcoming') {
            $tz = $user->timezone ?: 'Asia/Jakarta';
            $query->where('start_time', '>=', now($tz)->startOfDay()->utc());
        }

        if (in_array($mode, ['offline', 'online', 'tbd'], true)) {
            $query->where('delivery_mode', $mode);
        }

        $items = $query->get()->map(function ($schedule) use ($user) {
            $schedule->setAttribute('can_edit', $user->can('update', $schedule));

            return $schedule;
        });

        return response()->json([
            'data' => $items,
            'counts' => $this->recurringSchedules->modeCountsForClassroom($classroom),
            'my_role' => $user->classRole($classroom),
            'default_location' => $classroom->default_location,
            'virtual_class_url' => $classroom->virtual_class_url,
            'class_type' => $classroom->class_type ?: 'kuliah',
        ]);
    }

    public function generateSchedules(Request $request, Classroom $classroom): JsonResponse
    {
        Gate::authorize('update', $classroom);

        $allowedModes = $classroom->class_type === 'praktikum'
            ? ['offline', 'online']
            : ['offline', 'online', 'tbd'];

        $validated = $request->validate([
            'schedule_day_of_week' => ['nullable', 'integer', 'between:1,7'],
            'schedule_start_clock' => ['required', 'date_format:H:i'],
            'schedule_end_clock' => ['nullable', 'date_format:H:i'],
            'schedule_time_slot' => ['nullable', 'string', 'max:30'],
            'semester_start_date' => ['required', 'date'],
            'total_meetings' => ['required', 'integer', 'between:1,32'],
            'initial_mode' => ['required', Rule::in($allowedModes)],
            'initial_mode_weeks' => ['nullable', 'integer', 'between:0,32'],
            'slot_config_start' => ['nullable', 'date_format:H:i'],
            'slot_config_minutes' => ['nullable', 'integer', 'between:15,180'],
            'remind_before_minutes' => ['nullable', 'integer', 'between:0,1440'],
            'replace_future_recurring' => ['nullable', 'boolean'],
        ]);

        if (
            ! empty($validated['schedule_end_clock'])
            && $validated['schedule_end_clock'] <= $validated['schedule_start_clock']
        ) {
            return response()->json([
                'message' => 'Jam selesai jadwal rutin harus lebih besar dari jam mulai.',
            ], 422);
        }

        $user = $request->user();
        $dayOfWeek = (int) ($validated['schedule_day_of_week']
            ?? \Carbon\Carbon::parse($validated['semester_start_date'])->dayOfWeekIso);
        $replaceFuture = $request->boolean('replace_future_recurring', true);

        $generatedCount = DB::transaction(function () use ($classroom, $validated, $user, $dayOfWeek, $replaceFuture) {
            $classroom->update([
                'schedule_day_of_week' => $dayOfWeek,
                'schedule_start_clock' => $validated['schedule_start_clock'],
                'schedule_end_clock' => $validated['schedule_end_clock'] ?? null,
                'schedule_time_slot' => $validated['schedule_time_slot'] ?? null,
                'semester_start_date' => $validated['semester_start_date'],
                'total_meetings' => (int) $validated['total_meetings'],
                'initial_mode' => $validated['initial_mode'],
                'initial_mode_weeks' => $classroom->class_type === 'praktikum'
                    ? null
                    : ($validated['initial_mode_weeks'] ?? null),
                'slot_config_start' => $validated['slot_config_start'] ?? ($classroom->slot_config_start ?: '07:30'),
                'slot_config_minutes' => $validated['slot_config_minutes'] ?? ($classroom->slot_config_minutes ?: 60),
                'schedule_summary' => $this->recurringSchedules->formatScheduleSummary(
                    $dayOfWeek,
                    $validated['schedule_start_clock'],
                    $validated['schedule_end_clock'] ?? null,
                    $validated['schedule_time_slot'] ?? null,
                    $user->timezone ?: 'Asia/Jakarta',
                ),
            ]);

            return $this->recurringSchedules->generateForClassroom(
                $classroom->fresh(),
                $user,
                $replaceFuture,
                (int) ($validated['remind_before_minutes'] ?? ($validated['initial_mode'] === 'online' ? 30 : 60)),
            );
        });

        return response()->json([
            'message' => "{$generatedCount} jadwal pertemuan berhasil dibuat otomatis.",
            'data' => [
                'classroom' => $classroom->fresh()->loadCount(['classMembers as members_count', 'materials', 'schedules']),
                'generated_count' => $generatedCount,
                'counts' => $this->recurringSchedules->modeCountsForClassroom($classroom),
            ],
        ]);
    }

    public function update(Request $request, Classroom $classroom): JsonResponse
    {
        Gate::authorize('update', $classroom);

        $nextClassType = $request->input('class_type', $classroom->class_type ?: 'kuliah');

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'class_type' => ['sometimes', Rule::in(['kuliah', 'praktikum'])],
            'lecturer_name' => [
                Rule::requiredIf($nextClassType !== 'praktikum' && ($request->exists('lecturer_name') || $classroom->class_type === 'praktikum')),
                'nullable',
                'string',
                'max:255',
            ],
            'default_location' => ['nullable', 'string', 'max:255'],
            'virtual_class_url' => ['nullable', 'url', 'max:500'],
            'initial_mode' => ['sometimes', 'nullable', Rule::in(['offline', 'online', 'tbd'])],
            'semester' => ['sometimes', 'required', 'string', 'max:100'],
            'schedule_summary' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'is_archived' => ['sometimes', 'boolean'],
            'class_code' => ['sometimes', 'required', 'string', 'max:15', Rule::unique('classes', 'class_code')->ignore($classroom->id)],
        ]);

        if ($nextClassType === 'praktikum') {
            $validated['lecturer_name'] = null;
            $effectiveMode = $validated['initial_mode'] ?? $classroom->initial_mode;
            if ($effectiveMode === 'offline') {
                $validated['virtual_class_url'] = null;
            } elseif ($effectiveMode === 'online') {
                $validated['default_location'] = null;
            }
        }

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
