<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Note;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkspaceTask;
use App\Services\PolymorphicAttachmentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(
        private readonly PolymorphicAttachmentService $attachments,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'attachable_type' => ['required', Rule::in(['Schedule', 'Task', 'WorkspaceTask', 'Note'])],
            'attachable_id' => ['required', 'integer'],
            'attachment_type' => ['required', Rule::in(['file', 'link'])],
            'file' => ['required_if:attachment_type,file', 'file', 'mimes:ppt,pptx,pdf', 'max:25600'],
            'title' => ['nullable', 'string', 'max:255'],
            'external_url' => ['required_if:attachment_type,link', 'nullable', 'url', 'max:500'],
        ]);

        $target = $this->resolveTarget($validated['attachable_type'], (int) $validated['attachable_id']);
        $this->authorizeWrite($request->user(), $target);

        $folder = match ($validated['attachable_type']) {
            'Schedule' => 'schedules',
            'Task' => 'tasks',
            'WorkspaceTask' => 'workspace-tasks',
            'Note' => 'notes',
        };

        $files = $validated['attachment_type'] === 'file' ? [$request->file('file')] : [];
        $links = $validated['attachment_type'] === 'link'
            ? [[
                'title' => $validated['title'] ?? $validated['external_url'],
                'external_url' => $validated['external_url'],
            ]]
            : [];

        $this->attachments->syncNewAttachments($target, $request->user(), $folder, $files, $links);

        $created = $target->attachments()->latest('id')->first();

        return response()->json([
            'message' => 'Lampiran berhasil ditambahkan.',
            'data' => $created,
        ], 201);
    }

    public function download(Request $request, Attachment $attachment): StreamedResponse|JsonResponse
    {
        $target = $attachment->attachable;
        if (! $target) {
            return response()->json(['message' => 'Entitas induk lampiran tidak ditemukan.'], 404);
        }

        $this->authorizeView($request->user(), $target);

        if ($attachment->attachment_type === 'link' || ! $attachment->file_path) {
            return response()->json([
                'message' => 'Lampiran ini berupa tautan eksternal.',
                'data' => ['external_url' => $attachment->external_url],
            ], 422);
        }

        if (! Storage::disk('public')->exists($attachment->file_path)) {
            return response()->json(['message' => 'Berkas lampiran tidak ditemukan.'], 404);
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }

    public function destroy(Request $request, Attachment $attachment): JsonResponse
    {
        $user = $request->user();
        $target = $attachment->attachable;

        if ($user->id !== $attachment->uploaded_by) {
            if (! $target) {
                abort(403);
            }
            $this->authorizeWrite($user, $target);
        }

        if ($attachment->file_path && Storage::disk('public')->exists($attachment->file_path)) {
            Storage::disk('public')->delete($attachment->file_path);
        }

        $attachment->delete();

        return response()->json([
            'message' => 'Lampiran berhasil dihapus.',
        ]);
    }

    private function resolveTarget(string $type, int $id): Model
    {
        return match ($type) {
            'Schedule' => Schedule::findOrFail($id),
            'Task' => Task::findOrFail($id),
            'WorkspaceTask' => WorkspaceTask::findOrFail($id),
            'Note' => Note::findOrFail($id),
        };
    }

    private function authorizeView(User $user, Model $target): void
    {
        if ($target instanceof WorkspaceTask) {
            Gate::forUser($user)->authorize('viewKanban', $target->workspace);

            return;
        }

        Gate::forUser($user)->authorize('view', $target);
    }

    private function authorizeWrite(User $user, Model $target): void
    {
        if ($target instanceof WorkspaceTask) {
            Gate::forUser($user)->authorize('manageTasks', $target->workspace);

            return;
        }

        Gate::forUser($user)->authorize('update', $target);
    }
}
