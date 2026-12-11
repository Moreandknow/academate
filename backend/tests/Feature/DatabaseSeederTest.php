<?php

namespace Tests\Feature;

use App\Models\AuthLog;
use App\Models\ClassMaterial;
use App\Models\Classroom;
use App\Models\Note;
use App\Models\Notification;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\TelegramLinkToken;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Models\WorkspaceTask;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_complete_anonymous_four_account_dataset(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $emails = [
            'dosen@demo.academate.my.id',
            'mahasiswa01@demo.academate.my.id',
            'mahasiswa02@demo.academate.my.id',
            'mahasiswa03@demo.academate.my.id',
        ];

        $this->assertSame(4, User::count());
        $this->assertSame(7, Classroom::count());
        $this->assertSame(8, ClassMaterial::count());
        $this->assertGreaterThan(70, Schedule::count());
        $this->assertSame(6, Task::count());
        $this->assertSame(4, Workspace::count());
        $this->assertSame(22, WorkspaceTask::count());
        $this->assertSame(12, Note::count());
        $this->assertSame(16, Notification::count());
        $this->assertSame(7, AuthLog::count());
        $this->assertSame(2, TelegramLinkToken::count());

        // Verifikasi setiap akun memiliki cakupan lengkap seluruh skema & alur
        foreach ($emails as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $this->assertGreaterThanOrEqual(1, $user->classes()->wherePivot('role', 'owner')->where('classes.is_archived', false)->count(), "{$email} must own at least 1 active class");
            $this->assertGreaterThanOrEqual(1, $user->classes()->wherePivot('role', 'member')->where('classes.is_archived', false)->count(), "{$email} must join at least 1 class as member");
            $this->assertGreaterThanOrEqual(1, $user->classes()->where('classes.is_archived', true)->count(), "{$email} must have archived class");

            $this->assertGreaterThanOrEqual(1, WorkspaceMember::where('user_id', $user->id)->where('role', 'leader')->count(), "{$email} must be leader in at least 1 workspace");
            $this->assertGreaterThanOrEqual(2, WorkspaceMember::where('user_id', $user->id)->where('role', 'member')->count(), "{$email} must be member in at least 2 workspaces");

            $this->assertTrue(WorkspaceTask::where('assignee_id', $user->id)->where('status', 'To Do')->exists(), "{$email} needs To Do workspace task");
            $this->assertTrue(WorkspaceTask::where('assignee_id', $user->id)->where('status', 'In Progress')->exists(), "{$email} needs In Progress workspace task");
            $this->assertTrue(WorkspaceTask::where('assignee_id', $user->id)->where('status', 'Done')->exists(), "{$email} needs Done workspace task");

            $this->assertTrue(DB::table('task_completions')->where('user_id', $user->id)->where('status', 'todo')->exists(), "{$email} needs todo class task");
            $this->assertTrue(DB::table('task_completions')->where('user_id', $user->id)->where('status', 'in_progress')->exists(), "{$email} needs in_progress class task");
            $this->assertTrue(DB::table('task_completions')->where('user_id', $user->id)->where('status', 'done')->exists(), "{$email} needs done class task");

            $this->assertTrue(Note::where('user_id', $user->id)->where('is_shared', true)->exists(), "{$email} needs shared note");
            $this->assertTrue(Note::where('user_id', $user->id)->where('is_shared', false)->exists(), "{$email} needs personal note");

            foreach (['tenggat', 'kelas', 'kelompok', 'sistem'] as $cat) {
                $this->assertTrue(Notification::where('user_id', $user->id)->where('category', $cat)->exists(), "{$email} needs notification category {$cat}");
            }

            $this->assertTrue(Reminder::where('user_id', $user->id)->where('remindable_type', 'Task')->exists(), "{$email} needs Task reminder");
            $this->assertTrue(Reminder::where('user_id', $user->id)->where('remindable_type', 'Schedule')->exists(), "{$email} needs Schedule reminder");
            $this->assertTrue(Reminder::where('user_id', $user->id)->where('remindable_type', 'WorkspaceTask')->exists(), "{$email} needs WorkspaceTask reminder");
        }

        Storage::disk('public')->assertExists('materials/demo/modul-normalisasi-basis-data.pdf');
        Storage::disk('public')->assertExists('materials/demo/slide-arsitektur-rpl.pptx');
    }
}
