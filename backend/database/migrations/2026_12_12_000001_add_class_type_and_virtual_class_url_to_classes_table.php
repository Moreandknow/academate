<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->string('class_type', 20)->default('kuliah')->after('name');
            $table->string('lecturer_name')->nullable()->change();
            $table->string('virtual_class_url', 500)->nullable()->after('default_location');
        });
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropColumn(['class_type', 'virtual_class_url']);
        });
    }
};
