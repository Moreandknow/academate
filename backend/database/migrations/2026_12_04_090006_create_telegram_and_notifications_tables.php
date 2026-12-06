<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique('uk_tc_user')->constrained('users')->cascadeOnDelete();
            $table->string('telegram_chat_id', 100)->unique('uk_tc_chat');
            $table->string('telegram_username', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('remind_task_h24')->default(true);
            $table->boolean('remind_task_h3')->default(true);
            $table->unsignedInteger('remind_schedule_mins')->default(30);
            $table->boolean('stop_on_task_done')->default(true);
            $table->timestamp('connected_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();
        });

        Schema::create('telegram_link_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token', 64)->unique('uk_tlt_token');
            $table->dateTime('expires_at');
            $table->dateTime('used_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'expires_at'], 'idx_tlt_user_expires');
        });

        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('remindable_type', 100);
            $table->unsignedBigInteger('remindable_id');
            $table->string('reminder_label', 30)->nullable();
            $table->dateTime('remind_at');
            $table->boolean('is_sent')->default(false);
            $table->dateTime('sent_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();

            $table->index(['is_sent', 'remind_at'], 'idx_rem_due');
            $table->index(['remindable_type', 'remindable_id'], 'idx_rem_target');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('category', ['tenggat', 'kelas', 'kelompok', 'sistem']);
            $table->string('title');
            $table->text('message');
            $table->string('notifiable_type', 100)->nullable();
            $table->unsignedBigInteger('notifiable_id')->nullable();
            $table->boolean('is_read')->default(false);
            $table->dateTime('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'is_read', 'category', 'created_at'], 'idx_notif_user_read_cat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('reminders');
        Schema::dropIfExists('telegram_link_tokens');
        Schema::dropIfExists('telegram_connections');
    }
};
