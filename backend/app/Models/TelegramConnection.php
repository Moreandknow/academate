<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'telegram_chat_id',
    'telegram_username',
    'is_active',
    'remind_task_h24',
    'remind_task_h3',
    'remind_schedule_mins',
    'stop_on_task_done',
    'connected_at',
])]
class TelegramConnection extends Model
{
    public const CREATED_AT = 'connected_at';

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'remind_task_h24' => 'boolean',
            'remind_task_h3' => 'boolean',
            'stop_on_task_done' => 'boolean',
            'connected_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
