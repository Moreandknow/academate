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

        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->dateTime('due_date')->nullable();
            $table->boolean('is_private')->default(true);
            $table->timestamps();

            $table->index('class_id', 'idx_ws_class');
            $table->index('due_date', 'idx_ws_due');
        });

        Schema::create('workspace_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('role', ['leader', 'member'])->default('member');
            $table->timestamp('joined_at')->useCurrent();

            $table->unique(['workspace_id', 'user_id'], 'uk_workspace_members');
            $table->index('user_id', 'idx_wm_user');
        });

        Schema::create('workspace_tasks', function (Blueprint $table) use ($isMysql) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('due_date');
            $table->unsignedInteger('weight')->default(1);
            $table->enum('status', ['To Do', 'In Progress', 'Done'])->default('To Do');
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status'], 'idx_wt_ws_status');
            $table->index(['assignee_id', 'status'], 'idx_wt_assignee_status');
            $table->index('due_date', 'idx_wt_due');
            if ($isMysql) {
                $table->fullText(['title', 'description'], 'ft_wtasks_search');
            }
        });

        if ($isMysql) {
            DB::statement('ALTER TABLE workspace_tasks ADD CONSTRAINT chk_wt_weight CHECK (weight BETWEEN 1 AND 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_tasks');
        Schema::dropIfExists('workspace_members');
        Schema::dropIfExists('workspaces');
    }
};
