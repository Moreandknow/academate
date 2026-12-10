<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;

class SchedulePolicy
{
    public function view(User $user, Schedule $schedule): bool
    {
        return $user->isClassMember($schedule->class_id);
    }

    public function update(User $user, Schedule $schedule): bool
    {
        if ($schedule->is_recurring) {
            return $user->isClassOwner($schedule->class_id);
        }

        return $user->id === $schedule->created_by || $user->isClassOwner($schedule->class_id);
    }

    public function updateMode(User $user, Schedule $schedule): bool
    {
        return $this->update($user, $schedule);
    }

    public function delete(User $user, Schedule $schedule): bool
    {
        if ($schedule->is_recurring) {
            return $user->isClassOwner($schedule->class_id);
        }

        return $user->id === $schedule->created_by || $user->isClassOwner($schedule->class_id);
    }
}
