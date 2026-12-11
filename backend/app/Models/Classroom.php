<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('classes')]
#[Fillable([
    'name',
    'class_type',
    'lecturer_name',
    'default_location',
    'virtual_class_url',
    'semester',
    'schedule_summary',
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
    'description',
    'class_code',
    'owner_id',
    'is_archived',
])]
class Classroom extends Model
{
    protected $table = 'classes';

    protected function casts(): array
    {
        return [
            'is_archived' => 'boolean',
            'schedule_day_of_week' => 'integer',
            'semester_start_date' => 'date:Y-m-d',
            'total_meetings' => 'integer',
            'initial_mode_weeks' => 'integer',
            'slot_config_minutes' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function classMembers(): HasMany
    {
        return $this->hasMany(ClassMember::class, 'class_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_members', 'class_id', 'user_id')
            ->withPivot(['role', 'is_archived', 'joined_at']);
    }

    public function workspaces(): HasMany
    {
        return $this->hasMany(Workspace::class, 'class_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(ClassMaterial::class, 'class_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'class_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'class_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'class_id');
    }
}
