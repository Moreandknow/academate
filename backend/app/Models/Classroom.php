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
    'lecturer_name',
    'default_location',
    'semester',
    'schedule_summary',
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
