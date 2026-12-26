<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;

class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): bool
    {
        return $this->membership($user, $workspace) !== null;
    }

    public function update(User $user, Workspace $workspace): bool
    {
        $membership = $this->membership($user, $workspace);
        return $membership && (
            $membership->role === 'owner'
            || $membership->role === 'administrator'
            || in_array('*', $membership->permissions ?? [], true)
        );
    }

    public function manageMembers(User $user, Workspace $workspace): bool
    {
        $membership = $this->membership($user, $workspace);
        return $membership && (
            $membership->role === 'owner'
            || $membership->role === 'administrator'
            || in_array('*', $membership->permissions ?? [], true)
        );
    }

    public function manageSpotify(User $user, Workspace $workspace): bool
    {
        $membership = $this->membership($user, $workspace);
        return $membership && (
            $membership->role === 'owner'
            || in_array('*', $membership->permissions ?? [], true)
        );
    }

    public function managePlaylists(User $user, Workspace $workspace): bool
    {
        $membership = $this->membership($user, $workspace);
        if (!$membership) {
            return false;
        }

        $permissions = $membership->permissions ?? [];
        return in_array('*', $permissions, true)
            || in_array('playlist.manage', $permissions, true)
            || in_array($membership->role, ['owner', 'administrator', 'manager'], true);
    }

    public function useAI(User $user, Workspace $workspace): bool
    {
        $membership = $this->membership($user, $workspace);
        if (!$membership) {
            return false;
        }

        $permissions = $membership->permissions ?? [];
        return in_array('*', $permissions, true)
            || in_array('ai.use', $permissions, true)
            || in_array($membership->role, ['owner', 'administrator', 'manager'], true);
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        $membership = $this->membership($user, $workspace);
        return $membership && $membership->role === 'owner';
    }

    private function membership(User $user, Workspace $workspace): ?WorkspaceMembership
    {
        return $workspace->memberships()->where('user_id', $user->id)->first();
    }
}
