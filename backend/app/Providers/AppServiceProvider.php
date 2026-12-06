<?php

namespace App\Providers;

use App\Models\ClassMaterial;
use App\Models\Classroom;
use App\Models\Note;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\Workspace;
use App\Models\WorkspaceTask;
use App\Policies\ClassroomPolicy;
use App\Policies\NotePolicy;
use App\Policies\SchedulePolicy;
use App\Policies\TaskPolicy;
use App\Policies\WorkspacePolicy;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            'Schedule' => Schedule::class,
            'Task' => Task::class,
            'WorkspaceTask' => WorkspaceTask::class,
            'Note' => Note::class,
            'ClassMaterial' => ClassMaterial::class,
        ]);

        Gate::policy(Classroom::class, ClassroomPolicy::class);
        Gate::policy(Workspace::class, WorkspacePolicy::class);
        Gate::policy(Schedule::class, SchedulePolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(Note::class, NotePolicy::class);
    }
}
