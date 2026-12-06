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

        Schema::create('classes', function (Blueprint $table) use ($isMysql) {
            $table->id();
            $table->string('name');
            $table->string('lecturer_name');
            $table->string('default_location')->nullable();
            $table->string('semester', 100)->default('Ganjil 2026/2027');
            $table->string('schedule_summary', 150)->nullable();
            $table->text('description')->nullable();
            $table->string('class_code', 15)->unique('uk_classes_code');
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();

            $table->index('owner_id', 'idx_classes_owner');
            $table->index('is_archived', 'idx_classes_archived');
            if ($isMysql) {
                $table->fullText(['name', 'lecturer_name', 'class_code'], 'ft_classes_search');
            }
        });

        Schema::create('class_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('role', ['owner', 'member'])->default('member');
            $table->boolean('is_archived')->default(false);
            $table->timestamp('joined_at')->useCurrent();

            $table->unique(['class_id', 'user_id'], 'uk_class_members');
            $table->index(['user_id', 'role', 'is_archived'], 'idx_cm_user_role');
        });

        Schema::create('class_materials', function (Blueprint $table) use ($isMysql) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('topic', 150)->nullable();
            $table->text('description')->nullable();
            $table->enum('material_type', ['ppt', 'pdf', 'link']);
            $table->string('file_format', 15);
            $table->string('file_name')->nullable();
            $table->string('file_path', 500)->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->timestamps();

            $table->index(['class_id', 'material_type'], 'idx_mat_class_type');
            $table->index(['class_id', 'topic'], 'idx_mat_class_topic');
            if ($isMysql) {
                $table->fullText(['title', 'topic', 'description', 'file_name'], 'ft_materials_search');
            }
        });

        if ($isMysql) {
            DB::statement("ALTER TABLE class_materials ADD CONSTRAINT chk_mat_source CHECK ((material_type IN ('ppt', 'pdf') AND file_path IS NOT NULL) OR (material_type = 'link' AND external_url IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('class_materials');
        Schema::dropIfExists('class_members');
        Schema::dropIfExists('classes');
    }
};
