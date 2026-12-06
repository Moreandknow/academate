<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassMaterial;
use App\Models\ClassMember;
use App\Models\Note;
use App\Models\NoteChecklist;
use App\Models\Notification;
use App\Services\PolymorphicAttachmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class NoteController extends Controller
{
    public function __construct(
        private readonly PolymorphicAttachmentService $attachments,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $tab = $request->query('tab', 'all');
        $classId = $request->query('class_id');
        $search = trim((string) $request->query('search', ''));

        $userClassIds = ClassMember::where('user_id', $user->id)->pluck('class_id');

        $notes = collect();
        if ($tab !== 'materials') {
            $query = Note::query()
                ->with([
                    'classroom:id,name,class_code',
                    'author:id,name,nim,avatar_url',
                    'attachments',
                ])
                ->withCount([
                    'checklists',
                    'checklists as checked_checklists_count' => fn ($q) => $q->where('is_checked', true),
                ])
                ->latest('updated_at');

            match ($tab) {
                'private' => $query->where('user_id', $user->id)->where('is_shared', false),
                'shared' => $query->where('is_shared', true)->whereIn('class_id', $userClassIds),
                default => $query->where(function ($q) use ($user, $userClassIds) {
                    $q->where('user_id', $user->id)
                        ->orWhere(fn ($shared) => $shared->where('is_shared', true)->whereIn('class_id', $userClassIds));
                }),
            };

            if ($classId) {
                $query->where('class_id', (int) $classId);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%")
                        ->orWhere('category_label', 'like', "%{$search}%");
                });
            }

            $notes = $query->get();
        }

        $materials = collect();
        if (in_array($tab, ['all', 'materials'], true) && $userClassIds->isNotEmpty()) {
            $matQuery = ClassMaterial::query()
                ->whereIn('class_id', $userClassIds)
                ->with(['classroom:id,name,class_code', 'uploader:id,name,nim,avatar_url'])
                ->latest();

            if ($classId) {
                $matQuery->where('class_id', (int) $classId);
            }

            if ($search !== '') {
                $matQuery->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('topic', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            $materials = $matQuery->get();
        }

        $allAccessibleNotes = Note::query()
            ->where(function ($q) use ($user, $userClassIds) {
                $q->where('user_id', $user->id)
                    ->orWhere(fn ($shared) => $shared->where('is_shared', true)->whereIn('class_id', $userClassIds));
            })
            ->when($classId, fn ($q) => $q->where('class_id', (int) $classId))
            ->get(['id', 'user_id', 'is_shared']);

        $materialsCount = $userClassIds->isNotEmpty()
            ? ClassMaterial::whereIn('class_id', $userClassIds)
                ->when($classId, fn ($q) => $q->where('class_id', (int) $classId))
                ->count()
            : 0;

        $privateCount = $allAccessibleNotes->where('user_id', $user->id)->where('is_shared', false)->count();
        $sharedCount = $allAccessibleNotes->where('is_shared', true)->count();

        return response()->json([
            'data' => [
                'notes' => $notes,
                'materials' => $materials,
                'counts' => [
                    'all' => $allAccessibleNotes->count() + $materialsCount,
                    'private' => $privateCount,
                    'shared' => $sharedCount,
                    'materials' => $materialsCount,
                ],
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'category_label' => ['nullable', 'string', 'max:100'],
            'is_shared' => ['nullable', 'boolean'],
            'checklists' => ['nullable', 'array'],
            'checklists.*.content' => ['required_with:checklists.*', 'string', 'max:255'],
            'checklists.*.is_checked' => ['nullable', 'boolean'],
            'checklists.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'mimes:ppt,pptx,pdf', 'max:25600'],
            'links' => ['nullable', 'array'],
            'links.*.title' => ['required_with:links.*', 'string', 'max:255'],
            'links.*.external_url' => ['required_with:links.*', 'url', 'max:500'],
        ]);

        $user = $request->user();
        $isShared = (bool) ($validated['is_shared'] ?? false);
        $classId = isset($validated['class_id']) ? (int) $validated['class_id'] : null;

        if ($isShared && $classId === null) {
            return response()->json([
                'message' => 'Catatan yang dibagikan ke kelas harus memilih mata kuliah/kelas.',
            ], 422);
        }

        if ($classId !== null && ! $user->isClassMember($classId)) {
            return response()->json([
                'message' => 'Anda bukan anggota ruang kelas yang dipilih.',
            ], 403);
        }

        $note = DB::transaction(function () use ($request, $validated, $user, $isShared, $classId) {
            $note = Note::create([
                'user_id' => $user->id,
                'class_id' => $classId,
                'category_label' => $validated['category_label'] ?? null,
                'title' => $validated['title'],
                'content' => $validated['content'],
                'is_shared' => $isShared,
            ]);

            foreach ($validated['checklists'] ?? [] as $index => $item) {
                $note->checklists()->create([
                    'content' => $item['content'],
                    'is_checked' => (bool) ($item['is_checked'] ?? false),
                    'sort_order' => $item['sort_order'] ?? $index,
                ]);
            }

            $this->attachments->syncNewAttachments(
                $note,
                $user,
                'notes',
                $request->file('files', []),
                $validated['links'] ?? []
            );

            if ($isShared && $classId !== null) {
                $recipientIds = ClassMember::where('class_id', $classId)
                    ->where('user_id', '!=', $user->id)
                    ->pluck('user_id');

                if ($recipientIds->isNotEmpty()) {
                    $now = now();
                    Notification::insert(
                        $recipientIds->map(fn (int $recipientId) => [
                            'user_id' => $recipientId,
                            'category' => 'kelas',
                            'title' => "Catatan Baru Dibagikan: {$note->title}",
                            'message' => "{$user->name} membagikan catatan ke kelas.",
                            'notifiable_type' => 'Note',
                            'notifiable_id' => $note->id,
                            'is_read' => false,
                            'created_at' => $now,
                        ])->all()
                    );
                }
            }

            return $note;
        });

        return response()->json([
            'message' => 'Catatan berhasil disimpan.',
            'data' => $note->load(['classroom:id,name,class_code', 'author:id,name,nim,avatar_url', 'checklists', 'attachments']),
        ], 201);
    }

    public function show(Note $note): JsonResponse
    {
        Gate::authorize('view', $note);

        return response()->json([
            'data' => $note->load(['classroom:id,name,class_code', 'author:id,name,nim,avatar_url', 'checklists', 'attachments']),
        ]);
    }

    public function update(Request $request, Note $note): JsonResponse
    {
        Gate::authorize('update', $note);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'category_label' => ['nullable', 'string', 'max:100'],
            'is_shared' => ['sometimes', 'boolean'],
            'checklists' => ['nullable', 'array'],
            'checklists.*.content' => ['required_with:checklists.*', 'string', 'max:255'],
            'checklists.*.is_checked' => ['nullable', 'boolean'],
            'checklists.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $user = $request->user();
        $nextShared = array_key_exists('is_shared', $validated) ? (bool) $validated['is_shared'] : $note->is_shared;
        $nextClassId = array_key_exists('class_id', $validated)
            ? ($validated['class_id'] !== null ? (int) $validated['class_id'] : null)
            : $note->class_id;

        if ($nextShared && $nextClassId === null) {
            return response()->json([
                'message' => 'Catatan yang dibagikan ke kelas harus memilih mata kuliah/kelas.',
            ], 422);
        }

        if ($nextClassId !== null && ! $user->isClassMember($nextClassId)) {
            return response()->json([
                'message' => 'Anda bukan anggota ruang kelas yang dipilih.',
            ], 403);
        }

        DB::transaction(function () use ($note, $validated) {
            $noteData = collect($validated)->except('checklists')->all();
            $note->update($noteData);

            if (array_key_exists('checklists', $validated)) {
                $note->checklists()->delete();
                foreach ($validated['checklists'] ?? [] as $index => $item) {
                    $note->checklists()->create([
                        'content' => $item['content'],
                        'is_checked' => (bool) ($item['is_checked'] ?? false),
                        'sort_order' => $item['sort_order'] ?? $index,
                    ]);
                }
            }
        });

        return response()->json([
            'message' => 'Catatan berhasil diperbarui.',
            'data' => $note->fresh()->load(['classroom:id,name,class_code', 'author:id,name,nim,avatar_url', 'checklists', 'attachments']),
        ]);
    }

    public function destroy(Note $note): JsonResponse
    {
        Gate::authorize('delete', $note);

        $this->attachments->deleteAttachments($note);
        $note->delete();

        return response()->json([
            'message' => 'Catatan berhasil dihapus.',
        ]);
    }

    public function storeChecklist(Request $request, Note $note): JsonResponse
    {
        Gate::authorize('update', $note);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:255'],
            'is_checked' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $nextOrder = $validated['sort_order'] ?? (($note->checklists()->max('sort_order') ?? -1) + 1);

        $item = $note->checklists()->create([
            'content' => $validated['content'],
            'is_checked' => (bool) ($validated['is_checked'] ?? false),
            'sort_order' => $nextOrder,
        ]);

        return response()->json([
            'message' => 'Target belajar ditambahkan.',
            'data' => $item,
        ], 201);
    }

    public function updateChecklist(Request $request, NoteChecklist $checklist): JsonResponse
    {
        Gate::authorize('update', $checklist->note);

        $validated = $request->validate([
            'content' => ['sometimes', 'required', 'string', 'max:255'],
            'is_checked' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $checklist->update($validated);

        return response()->json([
            'message' => 'Target belajar diperbarui.',
            'data' => $checklist->fresh(),
        ]);
    }

    public function destroyChecklist(NoteChecklist $checklist): JsonResponse
    {
        Gate::authorize('update', $checklist->note);

        $checklist->delete();

        return response()->json([
            'message' => 'Target belajar dihapus.',
        ]);
    }
}
