<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'nim',
    'study_program',
    'email',
    'password',
    'timezone',
    'avatar_url',
    'password_changed_at',
])]
#[Hidden([
    'password',
    'remember_token',
    'google_id',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function hasCompletedProfile(): bool
    {
        return filled($this->nim) && filled($this->study_program);
    }

    public function getHasPasswordAttribute(): bool
    {
        return filled($this->attributes['password'] ?? null);
    }

    public function getHasGoogleAttribute(): bool
    {
        return filled($this->attributes['google_id'] ?? null);
    }

    public function getProfileCompletedAttribute(): bool
    {
        return $this->hasCompletedProfile();
    }

    public function withAuthAttributes(): self
    {
        return $this->append(['has_password', 'has_google', 'profile_completed']);
    }

    public function ownedClasses(): HasMany
    {
        return $this->hasMany(Classroom::class, 'owner_id');
    }

    public function classMemberships(): HasMany
    {
        return $this->hasMany(ClassMember::class, 'user_id');
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'class_members', 'user_id', 'class_id')
            ->withPivot(['role', 'is_archived', 'joined_at']);
    }

    public function workspaceMemberships(): HasMany
    {
        return $this->hasMany(WorkspaceMember::class, 'user_id');
    }

    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_members', 'user_id', 'workspace_id')
            ->withPivot(['role', 'joined_at']);
    }

    public function authLogs(): HasMany
    {
        return $this->hasMany(AuthLog::class, 'user_id');
    }

    public function telegramConnection(): HasOne
    {
        return $this->hasOne(TelegramConnection::class, 'user_id');
    }

    public function classRole(Classroom|int $classroom): ?string
    {
        $classId = $classroom instanceof Classroom ? $classroom->id : $classroom;

        return $this->classMemberships()
            ->where('class_id', $classId)
            ->value('role');
    }

    public function isClassOwner(Classroom|int $classroom): bool
    {
        return $this->classRole($classroom) === 'owner';
    }

    public function isClassMember(Classroom|int $classroom): bool
    {
        return $this->classRole($classroom) !== null;
    }

    public function workspaceRole(Workspace|int $workspace): ?string
    {
        $workspaceId = $workspace instanceof Workspace ? $workspace->id : $workspace;

        return $this->workspaceMemberships()
            ->where('workspace_id', $workspaceId)
            ->value('role');
    }

    public function isWorkspaceLeader(Workspace|int $workspace): bool
    {
        return $this->workspaceRole($workspace) === 'leader';
    }

    public function isWorkspaceMember(Workspace|int $workspace): bool
    {
        return $this->workspaceRole($workspace) !== null;
    }
}
