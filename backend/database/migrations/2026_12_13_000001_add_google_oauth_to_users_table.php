<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id', 100)->nullable()->unique('uk_users_google_id')->after('email');
            $table->string('nim', 30)->nullable()->change();
            $table->string('study_program', 100)->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->string('avatar_url', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('uk_users_google_id');
            $table->dropColumn('google_id');
            $table->string('nim', 30)->nullable(false)->change();
            $table->string('study_program', 100)->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
            $table->string('avatar_url', 255)->nullable()->change();
        });
    }
};
