<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceTask;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MySqlSchemaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mysql_triggers_stored_procedures_and_views(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('MySQL-specific trigger, stored procedure, and view integration test.');
        }

        $owner = User::factory()->create(['name' => 'Jennifer Laurent', 'nim' => '50423612']);
        $member = User::factory()->create(['name' => 'Rizky Pratama', 'nim' => '50423888']);
        $outsider = User::factory()->create(['name' => 'Dimas Outsider']);

        // 1. Trigger trg_classes_ai automatically registers owner in class_members
        $classroom = Classroom::create([
            'name' => 'Sistem Basis Data (3KA04)',
            'lecturer_name' => 'Dr. Hendra Wijaya',
            'class_code' => 'MYSQL-01',
            'owner_id' => $owner->id,
        ]);

        $this->assertDatabaseHas('class_members', [
            'class_id' => $classroom->id,
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);

        // 2. Stored Procedure sp_join_class registers member and rejects unknown code
        DB::select('CALL sp_join_class(?, ?)', [$member->id, 'MYSQL-01']);
        $this->assertDatabaseHas('class_members', [
            'class_id' => $classroom->id,
            'user_id' => $member->id,
            'role' => 'member',
        ]);

        $failedCode = false;
        try {
            DB::select('CALL sp_join_class(?, ?)', [$outsider->id, 'NO-SUCH-CODE']);
        } catch (QueryException $e) {
            $failedCode = str_contains($e->getMessage(), 'Kode undangan kelas tidak ditemukan');
        }
        $this->assertTrue($failedCode);

        // 3. Trigger trg_workspaces_ai automatically registers creator as leader
        $workspace = Workspace::create([
            'class_id' => $classroom->id,
            'created_by' => $owner->id,
            'name' => 'Kelompok 6 MySQL',
            'is_private' => true,
        ]);

        $this->assertDatabaseHas('workspace_members', [
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'role' => 'leader',
        ]);

        // 4. Trigger trg_wtasks_bi rejects non-member assignee
        $rejectedAssignee = false;
        try {
            WorkspaceTask::create([
                'workspace_id' => $workspace->id,
                'assignee_id' => $outsider->id,
                'created_by' => $owner->id,
                'title' => 'Should Fail Trigger',
                'due_date' => now()->addDays(2),
                'weight' => 3,
                'status' => 'To Do',
            ]);
        } catch (QueryException $e) {
            $rejectedAssignee = str_contains($e->getMessage(), 'bukan anggota workspace');
        }
        $this->assertTrue($rejectedAssignee);

        // 5. Trigger trg_wtasks_bi sets completed_at when inserted as Done
        $wt = WorkspaceTask::create([
            'workspace_id' => $workspace->id,
            'assignee_id' => $owner->id,
            'created_by' => $owner->id,
            'title' => 'Schema Migration Verified',
            'due_date' => now()->addDays(2),
            'weight' => 5,
            'status' => 'Done',
        ]);
        $this->assertNotNull($wt->fresh()->completed_at);

        // 6. Views: v_workspace_status_summary, v_workspace_contribution, v_class_task_progress, v_user_agenda
        $summaryRow = DB::table('v_workspace_status_summary')
            ->where('workspace_id', $workspace->id)
            ->first();
        $this->assertNotNull($summaryRow);
        $this->assertEquals(1, $summaryRow->done_count);
        $this->assertEquals(5, $summaryRow->done_weight);
        $this->assertEquals(100, $summaryRow->progress_pct);

        $contribRows = DB::select('CALL sp_workspace_contribution(?)', [$workspace->id]);
        $this->assertCount(1, $contribRows);
        $this->assertEquals(100.0, (float) $contribRows[0]->contribution_pct);

        $task = Task::create([
            'class_id' => $classroom->id,
            'created_by' => $owner->id,
            'title' => 'Tugas ERD MySQL',
            'due_date' => now()->addDays(3),
        ]);

        $progressRow = DB::table('v_class_task_progress')->where('task_id', $task->id)->first();
        $this->assertNotNull($progressRow);
        $this->assertEquals(2, $progressRow->total_members);
        $this->assertEquals(0, $progressRow->completed_members);

        $agendaCount = DB::table('v_user_agenda')->where('user_id', $owner->id)->count();
        $this->assertGreaterThanOrEqual(2, $agendaCount);
    }
}
