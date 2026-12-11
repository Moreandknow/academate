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
use App\Models\WorkspaceTask;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_anonymous_four_account_dataset_idempotently(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertDatabaseHas('users', ['email' => 'dosen@demo.academate.my.id', 'name' => 'Dosen Pengampu']);
        $this->assertDatabaseHas('users', ['email' => 'mahasiswa01@demo.academate.my.id', 'name' => 'Mahasiswa 01']);
        $this->assertDatabaseHas('users', ['email' => 'mahasiswa02@demo.academate.my.id', 'name' => 'Mahasiswa 02']);
        $this->assertDatabaseHas('users', ['email' => 'mahasiswa03@demo.academate.my.id', 'name' => 'Mahasiswa 03']);

        $this->assertSame(5, Classroom::count());
        $this->assertGreaterThanOrEqual(4, ClassMaterial::count());
        $this->assertGreaterThan(40, Schedule::count());
        $this->assertSame(4, Task::count());
        $this->assertSame(2, Workspace::count());
        $this->assertSame(7, WorkspaceTask::count());
        $this->assertSame(4, Note::count());
        $this->assertGreaterThan(0, Reminder::count());
        $this->assertSame(7, Notification::count());
        $this->assertSame(4, AuthLog::count());
        $this->assertSame(1, TelegramLinkToken::count());

        Storage::disk('public')->assertExists('materials/demo/modul-normalisasi-basis-data.pdf');
    }
}
