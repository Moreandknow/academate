<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\User;

class ClassroomPolicy
{
    public function view(User $user, Classroom $classroom): bool
    {
        return $user->isClassMember($classroom);
    }

    public function update(User $user, Classroom $classroom): bool
    {
        return $user->isClassOwner($classroom);
    }

    public function delete(User $user, Classroom $classroom): bool
    {
        return $user->isClassOwner($classroom);
    }

    public function manageMembers(User $user, Classroom $classroom): bool
    {
        return $user->isClassOwner($classroom);
    }

    public function regenerateCode(User $user, Classroom $classroom): bool
    {
        return $user->isClassOwner($classroom);
    }

    public function createMaterial(User $user, Classroom $classroom): bool
    {
        return $user->isClassMember($classroom);
    }

    public function createSchedule(User $user, Classroom $classroom): bool
    {
        return $user->isClassMember($classroom);
    }

    public function createTask(User $user, Classroom $classroom): bool
    {
        return $user->isClassMember($classroom);
    }
}
