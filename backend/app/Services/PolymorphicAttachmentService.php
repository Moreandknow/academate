<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PolymorphicAttachmentService
{
    /**
     * Attach uploaded files or external links to an attachable model.
     *
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, array{title: string, external_url: string}>  $links
     */
    public function syncNewAttachments(Model $attachable, User $uploader, string $folder, array $files = [], array $links = []): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $ext = strtoupper($file->getClientOriginalExtension());
            $path = Storage::disk('public')->putFile("attachments/{$folder}/{$attachable->getKey()}", $file);

            $attachable->attachments()->create([
                'uploaded_by' => $uploader->id,
                'title' => $file->getClientOriginalName(),
                'attachment_type' => 'file',
                'file_format' => $ext ?: 'FILE',
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'file_size_bytes' => $file->getSize(),
                'created_at' => now(),
            ]);
        }

        foreach ($links as $link) {
            if (empty($link['external_url'])) {
                continue;
            }

            $attachable->attachments()->create([
                'uploaded_by' => $uploader->id,
                'title' => $link['title'] ?? $link['external_url'],
                'attachment_type' => 'link',
                'file_format' => 'LINK',
                'external_url' => $link['external_url'],
                'created_at' => now(),
            ]);
        }
    }

    public function deleteAttachments(Model $attachable): void
    {
        $attachable->attachments()->each(function (Attachment $attachment): void {
            if ($attachment->file_path && Storage::disk('public')->exists($attachment->file_path)) {
                Storage::disk('public')->delete($attachment->file_path);
            }
            $attachment->delete();
        });
    }
}
