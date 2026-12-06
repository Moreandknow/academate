<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): bool
    {
        if ($user->isWorkspaceMember($workspace)) {
            return true;
        }

        return ! $workspace->is_private && $user->isClassMember($workspace->class_id);
    }

    public function viewKanban(User $user, Workspace $workspace): bool
    {
        return $user->isWorkspaceMember($workspace);
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $user->isWorkspaceLeader($workspace);
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        return $user->isWorkspaceLeader($workspace);
    }

    public function manageMembers(User $user, Workspace $workspace): bool
    {
        return $user->isWorkspaceLeader($workspace);
    }

    public function manageTasks(User $user, Workspace $workspace): bool
    {
        return $user->isWorkspaceMember($workspace);
    }
}
