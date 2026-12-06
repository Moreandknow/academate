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

        Schema::create('notes', function (Blueprint $table) use ($isMysql) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('category_label', 100)->nullable();
            $table->string('title');
            $table->longText('content');
            $table->boolean('is_shared')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_shared'], 'idx_note_user_shared');
            $table->index(['class_id', 'is_shared'], 'idx_note_class_shared');
            if ($isMysql) {
                $table->fullText(['title', 'content'], 'ft_note_search');
            }
        });

        Schema::create('note_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('note_id')->constrained('notes')->cascadeOnDelete();
            $table->string('content');
            $table->boolean('is_checked')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['note_id', 'sort_order'], 'idx_nchk_note_order');
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->string('attachable_type', 100);
            $table->unsignedBigInteger('attachable_id');
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->enum('attachment_type', ['file', 'link']);
            $table->string('file_format', 15);
            $table->string('file_name')->nullable();
            $table->string('file_path', 500)->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['attachable_type', 'attachable_id'], 'idx_att_target');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('note_checklists');
        Schema::dropIfExists('notes');
    }
};
