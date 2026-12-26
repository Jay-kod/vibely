<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;

class WorkspaceMembershipPolicy
{
    public function update(User $user, WorkspaceMembership $membership): bool
    {
        $workspace = $membership->workspace;
        if (!$workspace || $membership->role === 'owner') {
            return false;
        }

        $actor = $workspace->memberships()->where('user_id', $user->id)->first();
        return $actor && (
            $actor->role === 'owner'
            || $actor->role === 'administrator'
            || in_array('*', $actor->permissions ?? [], true)
        );
    }

    public function delete(User $user, WorkspaceMembership $membership): bool
    {
        return $this->update($user, $membership);
    }
}
