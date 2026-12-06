<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NoteAndAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_notes_private_shared_checklists_and_tab_filtering(): void
    {
        Storage::fake('public');

        $author = User::factory()->create(['name' => 'Jennifer Laurent']);
        $classmate = User::factory()->create(['name' => 'Rizky Pratama']);
        $outsider = User::factory()->create();

        $classRes = $this->actingAs($author)->postJson('/api/v1/classrooms', [
            'name' => 'Sistem Basis Data (3KA04)',
            'lecturer_name' => 'Dr. Hendra',
            'class_code' => 'SBD-NOTE',
        ]);
        $classId = $classRes->json('data.id');
        $this->actingAs($classmate)->postJson('/api/v1/classrooms/join', ['class_code' => 'SBD-NOTE'])->assertOk();

        // Shared note without class_id fails validation
        $this->actingAs($author)
            ->postJson('/api/v1/notes', [
                'title' => 'Catatan Shared Invalid',
                'content' => 'Konten',
                'is_shared' => true,
            ])
            ->assertUnprocessable();

        // Private note linked to class_id + category_label + checklists + attachment
        $privateRes = $this->actingAs($author)->post('/api/v1/notes', [
            'title' => 'Rangkuman Normalisasi',
            'content' => '# 1NF, 2NF, 3NF',
            'class_id' => $classId,
            'category_label' => 'Semester Ganjil',
            'is_shared' => false,
            'checklists' => [
                ['content' => 'Pahami perbedaan 2NF dan 3NF', 'is_checked' => true],
                ['content' => 'Kerjakan latihan soal halaman 14', 'is_checked' => false],
            ],
            'files' => [UploadedFile::fake()->create('Ringkasan_NF.pdf', 300, 'application/pdf')],
        ], ['Accept' => 'application/json']);

        $privateRes->assertCreated()
            ->assertJsonCount(2, 'data.checklists')
            ->assertJsonCount(1, 'data.attachments');

        $privateNoteId = $privateRes->json('data.id');
        $checklistId = $privateRes->json('data.checklists.1.id');

        // Classmate cannot view private note
        $this->actingAs($classmate)
            ->getJson("/api/v1/notes/{$privateNoteId}")
            ->assertForbidden();

        // Toggle checklist item on private note
        $this->actingAs($author)
            ->patchJson("/api/v1/note-checklists/{$checklistId}", ['is_checked' => true])
            ->assertOk()
            ->assertJsonPath('data.is_checked', true);

        // Author creates a shared note
        $sharedRes = $this->actingAs($author)->postJson('/api/v1/notes', [
            'title' => 'Cheat Sheet SQL JOIN',
            'content' => 'INNER JOIN, LEFT JOIN, RIGHT JOIN',
            'class_id' => $classId,
            'is_shared' => true,
        ]);

        $sharedRes->assertCreated();
        $sharedNoteId = $sharedRes->json('data.id');

        // Classmate receives notification, can view shared note, cannot update/delete
        $this->assertDatabaseHas('notifications', [
            'user_id' => $classmate->id,
            'category' => 'kelas',
            'notifiable_type' => 'Note',
            'notifiable_id' => $sharedNoteId,
        ]);

        $this->actingAs($classmate)
            ->getJson("/api/v1/notes/{$sharedNoteId}")
            ->assertOk();

        $this->actingAs($classmate)
            ->putJson("/api/v1/notes/{$sharedNoteId}", ['title' => 'Hacked'])
            ->assertForbidden();

        $this->actingAs($outsider)
            ->getJson("/api/v1/notes/{$sharedNoteId}")
            ->assertForbidden();

        // Tab filtering for classmate: sees 1 shared note, 0 private notes
        $this->actingAs($classmate)
            ->getJson('/api/v1/notes?tab=shared')
            ->assertOk()
            ->assertJsonCount(1, 'data.notes');

        $this->actingAs($classmate)
            ->getJson('/api/v1/notes?tab=private')
            ->assertOk()
            ->assertJsonCount(0, 'data.notes');
    }

    public function test_polymorphic_attachments_store_download_and_delete(): void
    {
        Storage::fake('public');

        $author = User::factory()->create();
        $outsider = User::factory()->create();

        $noteRes = $this->actingAs($author)->postJson('/api/v1/notes', [
            'title' => 'Catatan Riset',
            'content' => 'Isi riset',
            'is_shared' => false,
        ]);
        $noteId = $noteRes->json('data.id');

        $attFileRes = $this->actingAs($author)->post('/api/v1/attachments', [
            'attachable_type' => 'Note',
            'attachable_id' => $noteId,
            'attachment_type' => 'file',
            'file' => UploadedFile::fake()->create('Referensi_Jurnal.pdf', 400, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $attFileRes->assertCreated()
            ->assertJsonPath('data.file_format', 'PDF');

        $attachmentId = $attFileRes->json('data.id');

        // Author downloads, outsider forbidden
        $this->actingAs($author)
            ->get("/api/v1/attachments/{$attachmentId}/download")
            ->assertOk();

        $this->actingAs($outsider)
            ->get("/api/v1/attachments/{$attachmentId}/download")
            ->assertForbidden();

        // Outsider cannot attach or delete
        $this->actingAs($outsider)
            ->deleteJson("/api/v1/attachments/{$attachmentId}")
            ->assertForbidden();

        $this->actingAs($author)
            ->deleteJson("/api/v1/attachments/{$attachmentId}")
            ->assertOk();

        $this->assertDatabaseMissing('attachments', ['id' => $attachmentId]);
    }
}
