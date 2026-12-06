<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceAndKanbanTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_creation_invitable_members_and_privacy_isolation(): void
    {
        $leader = User::factory()->create(['name' => 'Jennifer Laurent', 'nim' => '50423612']);
        $teammate = User::factory()->create(['name' => 'Rizky Pratama', 'nim' => '50423888']);
        $otherClassMate = User::factory()->create(['name' => 'Dimas Wahyu', 'nim' => '50423777']);
        $outsider = User::factory()->create(['name' => 'Budi Outsider']);

        $classRes = $this->actingAs($leader)->postJson('/api/v1/classrooms', [
            'name' => 'Data Mining (3KA04)',
            'lecturer_name' => 'Dr. Sari',
            'class_code' => 'DM-3KA04',
        ]);
        $classId = $classRes->json('data.id');

        $this->actingAs($teammate)->postJson('/api/v1/classrooms/join', ['class_code' => 'DM-3KA04'])->assertOk();
        $this->actingAs($otherClassMate)->postJson('/api/v1/classrooms/join', ['class_code' => 'DM-3KA04'])->assertOk();

        // Outsider cannot be invited because they are not in the classroom
        $this->actingAs($leader)
            ->postJson('/api/v1/workspaces', [
                'class_id' => $classId,
                'name' => 'Kelompok 6 — Prediksi Kelulusan',
                'is_private' => true,
                'member_ids' => [$outsider->id],
            ])
            ->assertUnprocessable();

        // Leader creates private workspace
        $wsRes = $this->actingAs($leader)->postJson('/api/v1/workspaces', [
            'class_id' => $classId,
            'name' => 'Kelompok 6 — Prediksi Kelulusan',
            'description' => 'Proyek akhir Data Mining',
            'due_date' => now()->addDays(14)->toIso8601String(),
            'is_private' => true,
        ]);

        $wsRes->assertCreated();
        $workspaceId = $wsRes->json('data.id');

        // Invitable search by NIM finds Rizky
        $this->actingAs($leader)
            ->getJson("/api/v1/workspaces/{$workspaceId}/invitable-members?q=50423888")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $teammate->id);

        // Add Rizky to workspace
        $this->actingAs($leader)
            ->postJson("/api/v1/workspaces/{$workspaceId}/members", [
                'user_id' => $teammate->id,
                'role' => 'member',
            ])
            ->assertCreated();

        // Classmate not in private workspace sees group summary on classroomGroups, but is forbidden from Kanban
        $this->actingAs($otherClassMate)
            ->getJson("/api/v1/classrooms/{$classId}/groups")
            ->assertOk()
            ->assertJsonPath('data.0.is_private', true)
            ->assertJsonPath('data.0.is_member', false);

        $this->actingAs($otherClassMate)
            ->getJson("/api/v1/workspaces/{$workspaceId}/kanban")
            ->assertForbidden();

        // Teammate is member -> can view Kanban
        $this->actingAs($teammate)
            ->getJson("/api/v1/workspaces/{$workspaceId}/kanban")
            ->assertOk()
            ->assertJsonPath('data.workspace.my_role', 'member');
    }

    public function test_kanban_tasks_weight_recap_contributions_and_completion_notifications(): void
    {
        $leader = User::factory()->create(['name' => 'Jennifer Laurent']);
        $member = User::factory()->create(['name' => 'Rizky Pratama']);
        $nonMember = User::factory()->create();

        $classRes = $this->actingAs($leader)->postJson('/api/v1/classrooms', [
            'name' => 'Sistem Basis Data',
            'lecturer_name' => 'Dr. Hendra',
            'class_code' => 'SBD-01',
        ]);
        $classId = $classRes->json('data.id');
        $this->actingAs($member)->postJson('/api/v1/classrooms/join', ['class_code' => 'SBD-01'])->assertOk();

        $wsRes = $this->actingAs($leader)->postJson('/api/v1/workspaces', [
            'class_id' => $classId,
            'name' => 'Kelompok 6',
            'member_ids' => [$member->id],
        ]);
        $workspaceId = $wsRes->json('data.id');

        // Cannot assign task to non-member of workspace
        $this->actingAs($leader)
            ->postJson("/api/v1/workspaces/{$workspaceId}/tasks", [
                'title' => 'Invalid Assignee Task',
                'assignee_id' => $nonMember->id,
                'due_date' => now()->addDays(5)->toIso8601String(),
                'weight' => 3,
            ])
            ->assertUnprocessable();

        // Leader gets a Done task worth 3 points
        $this->actingAs($leader)
            ->postJson("/api/v1/workspaces/{$workspaceId}/tasks", [
                'title' => 'Setup Repository & Skema',
                'assignee_id' => $leader->id,
                'due_date' => now()->addDays(3)->toIso8601String(),
                'weight' => 3,
                'status' => 'Done',
            ])
            ->assertCreated();

        // Member gets an In Progress task worth 2 points
        $taskRes = $this->actingAs($leader)
            ->postJson("/api/v1/workspaces/{$workspaceId}/tasks", [
                'title' => 'Eksplorasi & Cleaning Data',
                'assignee_id' => $member->id,
                'due_date' => now()->addDays(4)->toIso8601String(),
                'weight' => 2,
                'status' => 'In Progress',
                'links' => [['title' => 'Notebook Colab', 'external_url' => 'https://colab.research.google.com/example']],
            ]);

        $taskRes->assertCreated()
            ->assertJsonCount(1, 'data.attachments');

        $taskId = $taskRes->json('data.id');

        // Recap before member completes: Done=3, In Progress=2, total=5 => 60%
        $this->actingAs($leader)
            ->getJson("/api/v1/workspaces/{$workspaceId}/kanban")
            ->assertOk()
            ->assertJsonPath('data.recap.done_weight', 3)
            ->assertJsonPath('data.recap.in_progress_weight', 2)
            ->assertJsonPath('data.recap.progress_pct', 60);

        // Member moves their card to Done
        $this->actingAs($member)
            ->patchJson("/api/v1/workspace-tasks/{$taskId}/status", ['status' => 'Done'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Done');

        // Unsent reminder cleaned up & notification dispatched to leader
        $this->assertDatabaseMissing('reminders', [
            'remindable_type' => 'WorkspaceTask',
            'remindable_id' => $taskId,
            'is_sent' => false,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $leader->id,
            'category' => 'kelompok',
            'notifiable_type' => 'WorkspaceTask',
            'notifiable_id' => $taskId,
        ]);

        // Recap is now 100% and contribution is 60.0% leader / 40.0% member
        $kanban = $this->actingAs($leader)
            ->getJson("/api/v1/workspaces/{$workspaceId}/kanban")
            ->assertOk()
            ->assertJsonPath('data.recap.progress_pct', 100)
            ->assertJsonPath('data.contributions.0.contribution_pct', 60)
            ->assertJsonPath('data.contributions.1.contribution_pct', 40);

        // Workspaces index KPI
        $this->actingAs($member)
            ->getJson('/api/v1/workspaces')
            ->assertOk()
            ->assertJsonPath('data.kpi.active_workspaces_count', 1)
            ->assertJsonPath('data.kpi.completed_tasks_count', 1);
    }
}
