<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClassroomAndMaterialTest extends TestCase
{
    use RefreshDatabase;

    public function test_classroom_lifecycle_join_archive_and_member_management(): void
    {
        $owner = User::factory()->create(['name' => 'Jennifer Laurent', 'nim' => '50423612']);
        $member = User::factory()->create(['name' => 'Rizky Pratama', 'nim' => '50423999']);
        $outsider = User::factory()->create();

        // Owner creates classroom
        $createRes = $this->actingAs($owner)
            ->postJson('/api/v1/classrooms', [
                'name' => 'Sistem Basis Data (3KA04)',
                'lecturer_name' => 'Dr. Hendra Wijaya, M.T.',
                'default_location' => 'Ruang E422',
                'semester' => 'Ganjil 2026/2027',
                'schedule_summary' => 'Senin 08:00 – 10:00 WIB',
                'class_code' => 'BD-3KA04',
            ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.class_code', 'BD-3KA04');

        $classId = $createRes->json('data.id');

        // Member joins via class_code
        $this->actingAs($member)
            ->postJson('/api/v1/classrooms/join', ['class_code' => 'bd-3ka04'])
            ->assertOk()
            ->assertJsonPath('data.my_role', 'member');

        // Member cannot update classroom or regenerate code
        $this->actingAs($member)
            ->putJson("/api/v1/classrooms/{$classId}", ['name' => 'Hacked'])
            ->assertForbidden();

        $this->actingAs($member)
            ->postJson("/api/v1/classrooms/{$classId}/regenerate-code")
            ->assertForbidden();

        // Outsider cannot view summary or members
        $this->actingAs($outsider)
            ->getJson("/api/v1/classrooms/{$classId}/summary")
            ->assertForbidden();

        // Owner regenerates code & lists members
        $regenRes = $this->actingAs($owner)
            ->postJson("/api/v1/classrooms/{$classId}/regenerate-code");
        $regenRes->assertOk();
        $this->assertNotEquals('BD-3KA04', $regenRes->json('data.class_code'));

        $this->actingAs($owner)
            ->getJson("/api/v1/classrooms/{$classId}/members?search=Rizky")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nim', '50423999');

        // Member archives classroom for self
        $this->actingAs($member)
            ->patchJson("/api/v1/classrooms/{$classId}/archive", ['is_archived' => true])
            ->assertOk()
            ->assertJsonPath('data.is_archived', true);

        $this->actingAs($member)
            ->getJson('/api/v1/classrooms?filter=archived')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Owner removes member
        $this->actingAs($owner)
            ->deleteJson("/api/v1/classrooms/{$classId}/members/{$member->id}")
            ->assertOk();

        $this->actingAs($member)
            ->getJson("/api/v1/classrooms/{$classId}/summary")
            ->assertForbidden();
    }

    public function test_classroom_materials_upload_link_download_notification_and_delete(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create(['name' => 'Jennifer Laurent']);
        $member = User::factory()->create(['name' => 'Dimas Wahyu']);

        $createRes = $this->actingAs($owner)
            ->postJson('/api/v1/classrooms', [
                'name' => 'Rekayasa Perangkat Lunak (3KA04)',
                'lecturer_name' => 'Prof. Budi Santoso',
                'class_code' => 'RPL-3KA04',
            ]);

        $classId = $createRes->json('data.id');

        $this->actingAs($member)
            ->postJson('/api/v1/classrooms/join', ['class_code' => 'RPL-3KA04'])
            ->assertOk();

        // Upload PPTX material
        $file = UploadedFile::fake()->create('Slide_Pertemuan8.pptx', 1024, 'application/vnd.openxmlformats-officedocument.presentationml.presentation');

        $uploadRes = $this->actingAs($owner)
            ->post('/api/v1/classrooms/' . $classId . '/materials', [
                'title' => 'Slide Pertemuan 8 — Normalisasi',
                'topic' => 'Pertemuan 8',
                'description' => 'Materi normalisasi 1NF sampai BCNF',
                'material_type' => 'ppt',
                'file' => $file,
            ], ['Accept' => 'application/json']);

        $uploadRes->assertCreated()
            ->assertJsonPath('data.file_format', 'PPTX')
            ->assertJsonPath('data.material_type', 'ppt');

        $materialId = $uploadRes->json('data.id');

        // Notification dispatched to member
        $this->assertDatabaseHas('notifications', [
            'user_id' => $member->id,
            'category' => 'kelas',
            'notifiable_type' => 'ClassMaterial',
            'notifiable_id' => $materialId,
        ]);

        // Quick link via /api/v1/materials/link
        $linkRes = $this->actingAs($member)
            ->postJson('/api/v1/materials/link', [
                'class_id' => $classId,
                'title' => 'Folder Drive Pertemuan 8',
                'topic' => 'Pertemuan 8',
                'external_url' => 'https://drive.google.com/drive/folders/example',
            ]);

        $linkRes->assertCreated()
            ->assertJsonPath('data.material_type', 'link')
            ->assertJsonPath('data.file_format', 'LINK');

        $linkId = $linkRes->json('data.id');

        // Filter materials by type=ppt
        $this->actingAs($member)
            ->getJson("/api/v1/classrooms/{$classId}/materials?type=ppt")
            ->assertOk()
            ->assertJsonCount(1, 'data.materials');

        // Download uploaded file
        $this->actingAs($member)
            ->get("/api/v1/materials/{$materialId}/download")
            ->assertOk();

        // Owner can delete member's link material
        $this->actingAs($owner)
            ->deleteJson("/api/v1/materials/{$linkId}")
            ->assertOk();

        $this->assertDatabaseMissing('class_materials', ['id' => $linkId]);
    }
}
