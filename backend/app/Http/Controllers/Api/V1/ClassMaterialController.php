<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassMaterial;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClassMaterialController extends Controller
{
    public function index(Request $request, Classroom $classroom): JsonResponse
    {
        Gate::authorize('view', $classroom);

        $type = $request->query('type', 'all');
        $topic = trim((string) $request->query('topic', ''));
        $search = trim((string) $request->query('search', ''));

        $query = $classroom->materials()
            ->with('uploader:id,name,nim,avatar_url')
            ->latest();

        if (in_array($type, ['ppt', 'pdf', 'link'], true)) {
            $query->where('material_type', $type);
        }

        if ($topic !== '') {
            $query->where('topic', $topic);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('topic', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('file_name', 'like', "%{$search}%");
            });
        }

        $materials = $query->get();

        $topics = $classroom->materials()
            ->whereNotNull('topic')
            ->distinct()
            ->pluck('topic')
            ->values();

        $sharedNotes = $classroom->notes()
            ->where('is_shared', true)
            ->with('author:id,name,nim,avatar_url')
            ->latest()
            ->get();

        $breakdown = $classroom->materials()
            ->selectRaw("
                COUNT(*) as all_count,
                COUNT(CASE WHEN material_type = 'ppt' THEN 1 END) as ppt_count,
                COUNT(CASE WHEN material_type = 'pdf' THEN 1 END) as pdf_count,
                COUNT(CASE WHEN material_type = 'link' THEN 1 END) as link_count
            ")
            ->first();

        return response()->json([
            'data' => [
                'materials' => $materials,
                'topics' => $topics,
                'shared_notes' => $sharedNotes,
                'counts' => [
                    'all' => (int) ($breakdown->all_count ?? 0) + $sharedNotes->count(),
                    'ppt' => (int) ($breakdown->ppt_count ?? 0),
                    'pdf' => (int) ($breakdown->pdf_count ?? 0),
                    'link' => (int) ($breakdown->link_count ?? 0),
                    'notes' => $sharedNotes->count(),
                ],
            ],
        ]);
    }

    public function store(Request $request, Classroom $classroom): JsonResponse
    {
        Gate::authorize('createMaterial', $classroom);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'topic' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'material_type' => ['required', Rule::in(['ppt', 'pdf', 'link'])],
            'file' => ['required_if:material_type,ppt,pdf', 'file', 'mimes:ppt,pptx,pdf', 'max:25600'],
            'external_url' => ['required_if:material_type,link', 'nullable', 'url', 'max:500'],
        ]);

        $material = $this->createMaterialRecord($request, $classroom, $validated);

        return response()->json([
            'message' => 'Materi kuliah berhasil ditambahkan.',
            'data' => $material->load('uploader:id,name,nim,avatar_url'),
        ], 201);
    }

    public function storeLink(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'title' => ['required', 'string', 'max:255'],
            'topic' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'external_url' => ['required', 'url', 'max:500'],
        ]);

        $classroom = Classroom::findOrFail($validated['class_id']);
        Gate::authorize('createMaterial', $classroom);

        $validated['material_type'] = 'link';
        $material = $this->createMaterialRecord($request, $classroom, $validated);

        return response()->json([
            'message' => 'Tautan materi berhasil disimpan.',
            'data' => $material->load('uploader:id,name,nim,avatar_url'),
        ], 201);
    }

    public function download(ClassMaterial $material): StreamedResponse|JsonResponse
    {
        Gate::authorize('view', $material->classroom);

        if ($material->material_type === 'link' || ! $material->file_path) {
            return response()->json([
                'message' => 'Materi ini berupa tautan eksternal, bukan berkas unduhan.',
                'data' => ['external_url' => $material->external_url],
            ], 422);
        }

        if (! Storage::disk('public')->exists($material->file_path)) {
            return response()->json([
                'message' => 'Berkas materi tidak ditemukan di penyimpanan.',
            ], 404);
        }

        return Storage::disk('public')->download($material->file_path, $material->file_name);
    }

    public function destroy(Request $request, ClassMaterial $material): JsonResponse
    {
        $user = $request->user();
        $canDelete = $user->id === $material->uploaded_by || $user->isClassOwner($material->classroom);

        if (! $canDelete) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus materi ini.');
        }

        if ($material->file_path && Storage::disk('public')->exists($material->file_path)) {
            Storage::disk('public')->delete($material->file_path);
        }

        $material->delete();

        return response()->json([
            'message' => 'Materi kuliah berhasil dihapus.',
        ]);
    }

    private function createMaterialRecord(Request $request, Classroom $classroom, array $validated): ClassMaterial
    {
        $user = $request->user();
        $materialType = $validated['material_type'];
        $fileFormat = 'LINK';
        $fileName = null;
        $filePath = null;
        $fileSizeBytes = null;
        $externalUrl = null;

        if ($materialType === 'link') {
            $externalUrl = $validated['external_url'];
        } else {
            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension());
            $materialType = $ext === 'pdf' ? 'pdf' : 'ppt';
            $fileFormat = strtoupper($ext);
            $fileName = $file->getClientOriginalName();
            $fileSizeBytes = $file->getSize();
            $filePath = Storage::disk('public')->putFile("class-materials/{$classroom->id}", $file);
        }

        $material = ClassMaterial::create([
            'class_id' => $classroom->id,
            'uploaded_by' => $user->id,
            'title' => $validated['title'],
            'topic' => $validated['topic'] ?? null,
            'description' => $validated['description'] ?? null,
            'material_type' => $materialType,
            'file_format' => $fileFormat,
            'file_name' => $fileName,
            'file_path' => $filePath,
            'file_size_bytes' => $fileSizeBytes,
            'external_url' => $externalUrl,
        ]);

        $recipientIds = ClassMember::where('class_id', $classroom->id)
            ->where('user_id', '!=', $user->id)
            ->pluck('user_id');

        if ($recipientIds->isNotEmpty()) {
            $now = now();
            $label = $fileName ?? $material->title;
            Notification::insert(
                $recipientIds->map(fn (int $recipientId) => [
                    'user_id' => $recipientId,
                    'category' => 'kelas',
                    'title' => "Materi Baru di {$classroom->name}",
                    'message' => "{$label} diunggah oleh {$user->name}",
                    'notifiable_type' => 'ClassMaterial',
                    'notifiable_id' => $material->id,
                    'is_read' => false,
                    'created_at' => $now,
                ])->all()
            );
        }

        return $material;
    }
}
