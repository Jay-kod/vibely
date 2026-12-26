<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use App\Models\WorkspaceActivityLog;
use App\Models\WorkspaceMembership;
use App\Models\WorkspaceInvitation;
use App\Services\EntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Mail\WorkspaceInvitationMail;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request, EntitlementService $entitlements): Response
    {
        $user = $request->user();
        $workspaces = $user->workspaces()->with([
            'owner:id,name,email,role,plan',
            'memberships.user:id,name,email',
            'invitations:id,workspace_id,email,role,expires_at,accepted_at,rejected_at',
            'activityLogs.user:id,name',
        ])->get()->map(function (Workspace $workspace) use ($entitlements, $user): Workspace {
            $owner = $workspace->owner;
            $workspace->setAttribute('owner_has_premium', $owner ? $entitlements->hasActivePremium($owner) : false);
            $workspace->setAttribute('collaboration_locked', ! $entitlements->canUseWorkspaceCollaboration($workspace, $user));

            return $workspace;
        });

        return Inertia::render('User/Workspaces', [
            'workspaces' => $workspaces,
            'active_workspace_id' => $request->session()->get('active_workspace_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $workspace = Workspace::create([
            'owner_id' => $request->user()->id,
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . Str::lower(Str::random(6)),
            'description' => $validated['description'] ?? null,
            'settings' => ['spotify_sharing' => true],
        ]);

        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'role' => 'owner',
            'permissions' => ['*'],
            'joined_at' => now(),
        ]);

        WorkspaceActivityLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'workspace.created',
        ]);

        return redirect()->back()->with('success', 'Workspace created.');
    }

    public function updateSettings(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('update', $workspace);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'spotify_sharing' => ['required', 'boolean'],
        ]);

        $settings = $workspace->settings ?? [];
        $settings['spotify_sharing'] = (bool) $validated['spotify_sharing'];

        $workspace->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'settings' => $settings,
        ]);

        WorkspaceActivityLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'workspace.settings.updated',
        ]);

        return redirect()->back()->with('success', 'Workspace settings updated.');
    }

    public function switch(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('view', $workspace);
        $request->session()->put('active_workspace_id', $workspace->id);

        WorkspaceActivityLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'workspace.selected',
        ]);

        return redirect()->back()->with('success', "{$workspace->name} is now active.");
    }

    public function shareSpotify(Request $request, Workspace $workspace, EntitlementService $entitlements): RedirectResponse|JsonResponse
    {
        $this->authorize('manageSpotify', $workspace);

        if (! $entitlements->canUseWorkspaceCollaboration($workspace, $request->user())) {
            $message = 'Sharing Spotify into a workspace requires the workspace owner to have an active Premium plan.';

            if ($request->expectsJson()) {
                return response()->json([
                    'error' => $message,
                    'code' => 'premium_required',
                    'feature' => EntitlementService::FEATURE_WORKSPACE_COLLAB,
                    'upgrade_url' => route('user.upgrade'),
                ], 403);
            }

            abort(403, $message);
        }

        $connection = $request->user()->spotifyConnection;
        if (!$connection) {
            return redirect()->back()->with('error', 'Connect your Spotify account before sharing it.');
        }

        $existing = $workspace->spotifyConnections()
            ->wherePivot('spotify_connection_id', $connection->id)
            ->wherePivotNull('revoked_at')
            ->exists();

        if (!$existing) {
            $workspace->spotifyConnections()->attach($connection->id, ['authorised_by' => $request->user()->id]);
        }

        WorkspaceActivityLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'spotify.shared',
        ]);

        return redirect()->back()->with('success', 'Spotify account explicitly authorised for this workspace.');
    }

    public function revokeSpotify(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('manageSpotify', $workspace);

        $connection = $request->user()->spotifyConnection;
        if ($connection) {
            $workspace->spotifyConnections()->updateExistingPivot($connection->id, [
                'revoked_at' => now(),
            ]);
        }

        WorkspaceActivityLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'spotify.revoked',
        ]);

        return redirect()->back()->with('success', 'Spotify sharing revoked.');
    }

    public function invite(Request $request, Workspace $workspace, EntitlementService $entitlements): RedirectResponse|JsonResponse
    {
        $this->authorize('manageMembers', $workspace);

        if (! $entitlements->canUseWorkspaceCollaboration($workspace, $request->user())) {
            $message = 'Inviting members requires the workspace owner to have an active Premium plan.';

            if ($request->expectsJson()) {
                return response()->json([
                    'error' => $message,
                    'code' => 'premium_required',
                    'feature' => EntitlementService::FEATURE_WORKSPACE_COLLAB,
                    'upgrade_url' => route('user.upgrade'),
                ], 403);
            }

            abort(403, $message);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', 'in:administrator,manager,member'],
        ]);

        $pending = $workspace->invitations()
            ->where('email', $validated['email'])
            ->whereNull('accepted_at')
            ->whereNull('rejected_at')
            ->where('expires_at', '>', now())
            ->exists();

        if ($pending) {
            return redirect()->back()->with('error', 'An active invitation already exists for this email.');
        }

        $invitation = WorkspaceInvitation::create([
            'workspace_id' => $workspace->id,
            'invited_by' => $request->user()->id,
            'email' => $validated['email'],
            'role' => $validated['role'],
            'permissions' => $validated['role'] === 'member' ? ['music.view', 'music.use'] : ['music.view', 'music.use', 'playlist.manage'],
            'token' => bin2hex(random_bytes(32)),
            'expires_at' => now()->addDays(7),
        ]);
        $invitation->load('workspace');
        Mail::to($validated['email'])->send(
            new WorkspaceInvitationMail($invitation, $request->user())
        );

        WorkspaceActivityLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'workspace.member.invited',
            'metadata' => ['email' => $validated['email'], 'role' => $validated['role']],
        ]);

        return redirect()->back()->with('success', 'Workspace invitation created.');
    }

    public function updateMember(Request $request, Workspace $workspace, WorkspaceMembership $membership): RedirectResponse
    {
        $this->authorize('manageMembers', $workspace);
        $this->authorize('update', $membership);
        if ($membership->workspace_id !== $workspace->id) {
            abort(403);
        }

        $validated = $request->validate([
            'role' => ['required', 'in:administrator,manager,member'],
        ]);

        $membership->update([
            'role' => $validated['role'],
            'permissions' => match ($validated['role']) {
                'administrator' => ['*'],
                'manager' => ['music.view', 'music.use', 'playlist.manage', 'ai.use'],
                default => ['music.view', 'music.use'],
            },
        ]);

        WorkspaceActivityLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'workspace.member.role.updated',
            'metadata' => ['member_id' => $membership->user_id, 'role' => $validated['role']],
        ]);

        return redirect()->back()->with('success', 'Workspace member role updated.');
    }

    public function removeMember(Request $request, Workspace $workspace, WorkspaceMembership $membership): RedirectResponse
    {
        $this->authorize('manageMembers', $workspace);
        $this->authorize('delete', $membership);
        if ($membership->workspace_id !== $workspace->id) {
            abort(403);
        }
        if ($membership->role === 'owner') {
            return redirect()->back()->with('error', 'The workspace owner cannot be removed.');
        }

        $removedUserId = $membership->user_id;
        $membership->delete();

        WorkspaceActivityLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'workspace.member.removed',
            'metadata' => ['member_id' => $removedUserId],
        ]);

        return redirect()->back()->with('success', 'Workspace member removed.');
    }

    public function showInvitation(Request $request, string $token): Response
    {
        $invitation = WorkspaceInvitation::query()
            ->with('workspace')
            ->where('token', $token)
            ->whereNull('accepted_at')
            ->whereNull('rejected_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$invitation) {
            return Inertia::render('User/WorkspaceInvitation', [
                'invitation' => null,
                'error' => 'This invitation is invalid, expired, accepted, or declined.',
            ]);
        }

        if (strcasecmp($invitation->email, $request->user()->email) !== 0) {
            abort(403, 'This invitation belongs to a different account.');
        }

        return Inertia::render('User/WorkspaceInvitation', [
            'invitation' => [
                'token' => $invitation->token,
                'email' => $invitation->email,
                'role' => $invitation->role,
                'workspace' => [
                    'name' => $invitation->workspace->name,
                    'description' => $invitation->workspace->description,
                ],
                'expires_at' => $invitation->expires_at,
            ],
            'error' => null,
        ]);
    }

    public function rejectInvitation(Request $request, string $token): RedirectResponse
    {
        $invitation = WorkspaceInvitation::query()
            ->where('token', $token)
            ->whereNull('accepted_at')
            ->whereNull('rejected_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$invitation) {
            return redirect()->route('user.workspaces.index')->with('error', 'This invitation is invalid or has already been resolved.');
        }
        if (strcasecmp($invitation->email, $request->user()->email) !== 0) {
            abort(403, 'This invitation belongs to a different account.');
        }

        $invitation->update(['rejected_at' => now()]);
        WorkspaceActivityLog::create([
            'workspace_id' => $invitation->workspace_id,
            'user_id' => $request->user()->id,
            'action' => 'workspace.invitation.rejected',
        ]);

        return redirect()->route('user.workspaces.index')->with('success', 'Workspace invitation declined.');
    }

    public function acceptInvitation(Request $request, string $token): RedirectResponse
    {
        $invitation = WorkspaceInvitation::query()
            ->where('token', $token)
            ->whereNull('accepted_at')
            ->whereNull('rejected_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$invitation) {
            return redirect()->route('user.workspaces.index')->with('error', 'This invitation is invalid or has expired.');
        }

        if (strcasecmp($invitation->email, $request->user()->email) !== 0) {
            abort(403, 'This invitation belongs to a different account.');
        }

        $existing = WorkspaceMembership::where('workspace_id', $invitation->workspace_id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$existing) {
            WorkspaceMembership::create([
                'workspace_id' => $invitation->workspace_id,
                'user_id' => $request->user()->id,
                'role' => $invitation->role,
                'permissions' => $invitation->permissions,
                'joined_at' => now(),
            ]);
        }

        $invitation->update(['accepted_at' => now()]);

        WorkspaceActivityLog::create([
            'workspace_id' => $invitation->workspace_id,
            'user_id' => $request->user()->id,
            'action' => 'workspace.invitation.accepted',
        ]);

        return redirect()->route('user.workspaces.index')->with('success', 'Workspace invitation accepted.');
    }

    private function authorizeWorkspace(Request $request, Workspace $workspace): void
    {
        $membership = $workspace->memberships()->where('user_id', $request->user()->id)->first();
        if (!$membership) {
            abort(403);
        }
    }
}
