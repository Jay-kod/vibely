<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use App\Models\WorkspaceActivityLog;
use App\Models\WorkspaceInvitation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaces = Workspace::query()
            ->with(['owner:id,name,email'])
            ->withCount([
                'memberships',
                'invitations',
            ])
            ->latest()
            ->paginate(20)
            ->through(fn (Workspace $workspace) => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'description' => $workspace->description,
                'owner' => $workspace->owner ? [
                    'id' => $workspace->owner->id,
                    'name' => $workspace->owner->name,
                ] : null,
                'member_count' => $workspace->memberships_count,
                'invitation_count' => $workspace->invitations_count,
                'created_at' => $workspace->created_at,
            ]);

        return Inertia::render('Admin/Workspaces', [
            'workspaces' => $workspaces,
            'stats' => [
                'workspace_count' => Workspace::count(),
                'membership_count' => \App\Models\WorkspaceMembership::count(),
                'pending_invitation_count' => WorkspaceInvitation::whereNull('accepted_at')
                    ->whereNull('rejected_at')
                    ->where('expires_at', '>', now())
                    ->count(),
                'activity_count' => WorkspaceActivityLog::count(),
            ],
            'recent_activity' => WorkspaceActivityLog::query()
                ->with(['user:id,name'])
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn (WorkspaceActivityLog $activity) => [
                    'id' => $activity->id,
                    'workspace_id' => $activity->workspace_id,
                    'action' => $activity->action,
                    'user' => $activity->user?->name,
                    'created_at' => $activity->created_at,
                ]),
        ]);
    }

    public function show(Workspace $workspace): Response
    {
        $workspace->load([
            'owner:id,name,email',
            'memberships.user:id,name,email',
            'invitations:id,email,role,expires_at,accepted_at,rejected_at',
            'spotifyConnections:id,display_name,country,product,connected_at,revoked_at',
            'activityLogs.user:id,name',
        ]);

        return Inertia::render('Admin/WorkspaceDetail', [
            'workspace' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'description' => $workspace->description,
                'settings' => $workspace->settings,
                'owner' => $workspace->owner ? [
                    'id' => $workspace->owner->id,
                    'name' => $workspace->owner->name,
                    'email' => $workspace->owner->email,
                ] : null,
                'memberships' => $workspace->memberships->map(fn ($membership) => [
                    'id' => $membership->id,
                    'role' => $membership->role,
                    'permissions' => $membership->permissions,
                    'user' => $membership->user ? [
                        'id' => $membership->user->id,
                        'name' => $membership->user->name,
                        'email' => $membership->user->email,
                    ] : null,
                ]),
                'invitations' => $workspace->invitations,
                'spotify_shared' => $workspace->spotifyConnections
                    ->filter(fn ($connection) => !$connection->revoked_at)
                    ->count() > 0,
                'activity_logs' => $workspace->activityLogs
                    ->sortByDesc('created_at')
                    ->take(30)
                    ->values()
                    ->map(fn ($activity) => [
                        'id' => $activity->id,
                        'action' => $activity->action,
                        'user' => $activity->user?->name,
                        'created_at' => $activity->created_at,
                    ]),
            ],
        ]);
    }
}
