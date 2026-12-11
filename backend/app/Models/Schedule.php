<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'class_id',
    'created_by',
    'title',
    'category',
    'delivery_mode',
    'location',
    'description',
    'start_time',
    'end_time',
    'time_slot_label',
    'is_recurring',
    'meeting_number',
    'remind_before_minutes',
])]
class Schedule extends Model
{
    public const CATEGORY_LABELS = [
        'kuliah' => 'Kuliah Rutin',
        'pengganti' => 'Kuliah Pengganti',
        'praktikum' => 'Praktikum',
        'ujian' => 'Ujian / UTS / UAS',
        'diskusi' => 'Diskusi Kelompok',
        'lainnya' => 'Lainnya',
    ];

    public static function defaultTitleForCategory(?string $category): string
    {
        return self::CATEGORY_LABELS[$category ?? 'kuliah'] ?? 'Kuliah Rutin';
    }

    public static function formatReminderLabel(int $minutes): string
    {
        if ($minutes >= 60 && $minutes % 60 === 0) {
            $hours = intdiv($minutes, 60);

            return "H-{$hours}j";
        }

        return "H-{$minutes}m";
    }

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'is_recurring' => 'boolean',
            'meeting_number' => 'integer',
            'remind_before_minutes' => 'integer',
        ];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function reminders(): MorphMany
    {
        return $this->morphMany(Reminder::class, 'remindable');
    }
}
