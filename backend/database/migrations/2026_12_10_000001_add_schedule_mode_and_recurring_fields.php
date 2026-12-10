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

        Schema::table('classes', function (Blueprint $table) {
            $table->unsignedTinyInteger('schedule_day_of_week')->nullable()->after('schedule_summary');
            $table->string('schedule_start_clock', 5)->nullable()->after('schedule_day_of_week');
            $table->string('schedule_end_clock', 5)->nullable()->after('schedule_start_clock');
            $table->string('schedule_time_slot', 30)->nullable()->after('schedule_end_clock');
            $table->date('semester_start_date')->nullable()->after('schedule_time_slot');
            $table->unsignedSmallInteger('total_meetings')->nullable()->after('semester_start_date');
            $table->string('initial_mode', 20)->nullable()->after('total_meetings');
            $table->unsignedSmallInteger('initial_mode_weeks')->nullable()->after('initial_mode');
            $table->string('slot_config_start', 5)->nullable()->after('initial_mode_weeks');
            $table->unsignedSmallInteger('slot_config_minutes')->nullable()->after('slot_config_start');
        });

        if ($isMysql) {
            DB::statement("ALTER TABLE schedules MODIFY COLUMN category ENUM('kuliah', 'pengganti', 'praktikum', 'ujian', 'diskusi', 'lainnya') NOT NULL DEFAULT 'kuliah'");
        } else {
            Schema::table('schedules', function (Blueprint $table) {
                $table->string('category', 30)->default('kuliah')->change();
            });
        }

        Schema::table('schedules', function (Blueprint $table) {
            $table->string('delivery_mode', 20)->default('tbd')->after('category');
            $table->string('time_slot_label', 30)->nullable()->after('end_time');
            $table->boolean('is_recurring')->default(false)->after('time_slot_label');
            $table->unsignedSmallInteger('meeting_number')->nullable()->after('is_recurring');

            $table->index(['class_id', 'delivery_mode'], 'idx_sched_class_mode');
        });
    }

    public function down(): void
    {
        $isMysql = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex('idx_sched_class_mode');
            $table->dropColumn([
                'delivery_mode',
                'time_slot_label',
                'is_recurring',
                'meeting_number',
            ]);
        });

        DB::table('schedules')->where('category', 'pengganti')->update(['category' => 'kuliah']);

        if ($isMysql) {
            DB::statement("ALTER TABLE schedules MODIFY COLUMN category ENUM('kuliah', 'praktikum', 'ujian', 'diskusi', 'lainnya') NOT NULL DEFAULT 'kuliah'");
        }

        Schema::table('classes', function (Blueprint $table) {
            $table->dropColumn([
                'schedule_day_of_week',
                'schedule_start_clock',
                'schedule_end_clock',
                'schedule_time_slot',
                'semester_start_date',
                'total_meetings',
                'initial_mode',
                'initial_mode_weeks',
                'slot_config_start',
                'slot_config_minutes',
            ]);
        });
    }
};
