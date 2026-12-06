<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->enum('category', ['kuliah', 'praktikum', 'ujian', 'diskusi', 'lainnya'])->default('kuliah');
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->dateTime('start_time');
            $table->dateTime('end_time')->nullable();
            $table->unsignedInteger('remind_before_minutes')->default(30);
            $table->timestamps();

            $table->index(['class_id', 'start_time'], 'idx_sched_class_start');
            $table->index(['category', 'start_time'], 'idx_sched_category_start');
        });

        if ($isMysql) {
            DB::statement('ALTER TABLE schedules ADD CONSTRAINT chk_sched_time CHECK (end_time IS NULL OR end_time > start_time)');
        }

        Schema::create('tasks', function (Blueprint $table) use ($isMysql) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('due_date');
            $table->boolean('remind_h24')->default(true);
            $table->boolean('remind_h3')->default(true);
            $table->timestamps();

            $table->index(['class_id', 'due_date'], 'idx_task_class_due');
            if ($isMysql) {
                $table->fullText(['title', 'description'], 'ft_tasks_search');
            }
        });

        Schema::create('task_completions', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['todo', 'in_progress', 'done'])->default('todo');
            $table->text('personal_note')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();

            $table->primary(['task_id', 'user_id']);
            $table->index(['user_id', 'status'], 'idx_tc_user_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_completions');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('schedules');
    }
};
