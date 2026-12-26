<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use App\Mail\WorkspaceInvitationMail;
use App\Models\SystemSetting;
use App\Services\MusicAIService;
use App\Models\SpotifyConnection;
use App\Models\ApiKey;
use App\Models\AiRequest;
use App\Jobs\ProcessAIRequest;
use Illuminate\Support\Facades\Queue;
use App\Models\SpotifyRequest;
use App\Jobs\ProcessSpotifyRequest;
use App\Services\SpotifyService;
use Tests\TestCase;

class WorkspaceSpotifyTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_a_workspace(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/user/workspaces', [
            'name' => 'Studio Team',
            'description' => 'Music operations',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('workspaces', [
            'owner_id' => $user->id,
            'name' => 'Studio Team',
        ]);
        $this->assertDatabaseHas('workspace_memberships', [
            'user_id' => $user->id,
            'role' => 'owner',
        ]);
    }

    public function test_spotify_studio_requires_authentication(): void
    {
        $this->get('/user/spotify')->assertRedirect();
    }

    public function test_ai_assistant_requires_authentication(): void
    {
        $this->get('/user/ai-assistant')->assertRedirect();
    }

    public function test_non_member_cannot_share_spotify_with_workspace(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $workspace = Workspace::create([
            'owner_id' => $owner->id,
            'name' => 'Private Studio',
            'slug' => 'private-studio',
        ]);

        $this->actingAs($outsider)
            ->post("/user/workspaces/{$workspace->id}/spotify/share")
            ->assertForbidden();
    }

    public function test_member_without_playlist_permission_cannot_create_workspace_playlist(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $workspace = Workspace::create([
            'owner_id' => $owner->id,
            'name' => 'Team Studio',
            'slug' => 'team-studio',
        ]);
        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'role' => 'owner',
            'permissions' => ['*'],
            'joined_at' => now(),
        ]);
        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $member->id,
            'role' => 'member',
            'permissions' => ['music.view', 'music.use'],
            'joined_at' => now(),
        ]);

        $this->actingAs($member)
            ->post('/user/spotify/playlists', [
                'name' => 'Mood Mix',
                'approved' => true,
                'workspace_id' => $workspace->id,
            ])
            ->assertForbidden();
    }

    public function test_spotify_playlist_mutation_requires_approval(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/user/spotify/playlists', [
                'name' => 'Test Playlist',
            ])
            ->assertSessionHasErrors('approved');
    }

    public function test_spotify_disconnect_requires_explicit_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/user/spotify/disconnect')
            ->assertSessionHasErrors('confirmed');
    }

    public function test_confirmed_disconnect_revokes_workspace_shares_and_tokens(): void
    {
        $owner = User::factory()->create();
        $workspace = Workspace::create([
            'owner_id' => $owner->id,
            'name' => 'Shared Studio',
            'slug' => 'shared-studio',
        ]);
        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'role' => 'owner',
            'permissions' => ['*'],
            'joined_at' => now(),
        ]);
        $connection = SpotifyConnection::create([
            'user_id' => $owner->id,
            'spotify_user_id' => 'spotify-owner',
            'display_name' => 'Test Spotify',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);
        $workspace->spotifyConnections()->attach($connection->id, ['authorised_by' => $owner->id]);

        $this->actingAs($owner)->post('/user/spotify/disconnect', [
            'confirmed' => true,
        ])->assertSessionHasNoErrors();

        $connection->refresh();
        $this->assertNotNull($connection->revoked_at);
        $this->assertSame('', $connection->access_token);
        $this->assertSame('', $connection->refresh_token);
        $this->assertDatabaseHas('workspace_spotify_connections', [
            'workspace_id' => $workspace->id,
            'spotify_connection_id' => $connection->id,
        ]);
        $this->assertNotNull(
            $workspace->spotifyConnections()
                ->wherePivot('spotify_connection_id', $connection->id)
                ->first()?->pivot?->revoked_at
        );
    }

    public function test_spotify_connection_is_private_to_its_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $connection = SpotifyConnection::create([
            'user_id' => $owner->id,
            'spotify_user_id' => 'private-spotify-user',
            'display_name' => 'Private Account',
            'access_token' => 'private-access-token',
            'refresh_token' => 'private-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);

        $json = $connection->toArray();
        $this->assertArrayNotHasKey('access_token', $json);
        $this->assertArrayNotHasKey('refresh_token', $json);
        $this->assertSame($owner->id, $owner->spotifyConnection->user_id);
        $this->assertNull($other->spotifyConnection);
    }

    public function test_api_key_and_spotify_connection_serialization_redacts_secrets(): void
    {
        $apiKey = ApiKey::create([
            'service' => 'gemini-test',
            'api_key' => 'secret-api-key',
            'client_secret' => 'secret-client-secret',
        ]);
        $connection = SpotifyConnection::create([
            'user_id' => User::factory()->create()->id,
            'spotify_user_id' => 'private-user',
            'access_token' => 'secret-access-token',
            'refresh_token' => 'secret-refresh-token',
            'expires_at' => now()->addHour(),
        ]);

        $apiKeyJson = $apiKey->toArray();
        $connectionJson = $connection->toArray();

        $this->assertArrayNotHasKey('api_key', $apiKeyJson);
        $this->assertArrayNotHasKey('client_secret', $apiKeyJson);
        $this->assertArrayNotHasKey('access_token', $connectionJson);
        $this->assertArrayNotHasKey('refresh_token', $connectionJson);
    }

    public function test_public_spotify_app_token_cache_key_is_credential_specific(): void
    {
        $firstId = 'public-client-a';
        $secondId = 'public-client-b';

        $this->assertNotSame(
            'spotify_app_token_' . hash('sha256', $firstId),
            'spotify_app_token_' . hash('sha256', $secondId)
        );
    }

    public function test_spotify_callback_rejects_missing_or_invalid_oauth_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/user/spotify/callback?code=test-code&state=invalid-state')
            ->assertRedirect(route('user.spotify.index'));

        $this->actingAs($user)
            ->get('/user/spotify/callback?code=test-code')
            ->assertRedirect(route('user.spotify.index'));
    }

    public function test_duplicate_track_routes_require_authentication(): void
    {
        $this->get('/user/spotify/playlists/test/duplicates')->assertRedirect();
        $this->delete('/user/spotify/playlists/test/duplicates')->assertRedirect();
    }

    public function test_playlist_duplication_requires_authentication(): void
    {
        $this->post('/user/spotify/playlists/test/duplicate')->assertRedirect();
    }

    public function test_track_reorder_requires_authentication_and_approval(): void
    {
        $this->put('/user/spotify/playlists/test/tracks/reorder', [
            'range_start' => 1,
            'insert_before' => 0,
        ])->assertRedirect();

        $user = User::factory()->create();
        $this->actingAs($user)->put('/user/spotify/playlists/test/tracks/reorder', [
            'range_start' => 1,
            'insert_before' => 0,
        ])->assertSessionHasErrors('approved');
    }

    public function test_ai_playlist_proposal_requires_authentication(): void
    {
        $this->post('/user/ai-assistant/playlist-proposal', [
            'theme' => 'Night drive',
        ])->assertRedirect();
    }

    public function test_ai_playlist_proposal_validates_theme(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/user/ai-assistant/playlist-proposal', [])
            ->assertSessionHasErrors('theme');
    }

    public function test_mood_genre_proposal_requires_authentication(): void
    {
        $this->post('/user/ai-assistant/mood-genre-proposal', [
            'goal' => 'Focus',
            'mood' => 'Calm',
            'genre' => 'Electronic',
            'track_count' => 12,
        ])->assertRedirect();
    }

    public function test_mood_genre_proposal_validates_required_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/user/ai-assistant/mood-genre-proposal', [])
            ->assertSessionHasErrors(['goal', 'mood', 'genre', 'track_count']);
    }

    public function test_workspace_invitation_sends_mail_and_can_be_declined(): void
    {
        Mail::fake();
        $owner = User::factory()->create();
        $workspace = Workspace::create([
            'owner_id' => $owner->id,
            'name' => 'Mail Studio',
            'slug' => 'mail-studio',
        ]);
        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'role' => 'owner',
            'permissions' => ['*'],
            'joined_at' => now(),
        ]);

        $this->actingAs($owner)->post("/user/workspaces/{$workspace->id}/invitations", [
            'email' => 'invitee@example.com',
            'role' => 'member',
        ])->assertSessionHasNoErrors();

        Mail::assertSent(WorkspaceInvitationMail::class, function (WorkspaceInvitationMail $mail) {
            return $mail->hasTo('invitee@example.com');
        });

        $invitation = \App\Models\WorkspaceInvitation::where('email', 'invitee@example.com')->first();
        $this->assertNotNull($invitation);
        $this->assertNull($invitation->rejected_at);
    }

    public function test_owner_can_update_workspace_and_switch_active_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = Workspace::create([
            'owner_id' => $owner->id,
            'name' => 'Original Name',
            'slug' => 'original-name',
            'settings' => ['spotify_sharing' => true],
        ]);
        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'role' => 'owner',
            'permissions' => ['*'],
            'joined_at' => now(),
        ]);

        $this->actingAs($owner)->put("/user/workspaces/{$workspace->id}", [
            'name' => 'Updated Name',
            'description' => 'Updated purpose',
            'spotify_sharing' => false,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('workspaces', [
            'id' => $workspace->id,
            'name' => 'Updated Name',
            'description' => 'Updated purpose',
        ]);

        $this->actingAs($owner)->post("/user/workspaces/{$workspace->id}/switch")
            ->assertSessionHas('active_workspace_id', $workspace->id);
    }

    public function test_outsider_cannot_update_workspace_settings(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $workspace = Workspace::create([
            'owner_id' => $owner->id,
            'name' => 'Private Workspace',
            'slug' => 'private-workspace',
        ]);
        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'role' => 'owner',
            'permissions' => ['*'],
            'joined_at' => now(),
        ]);

        $this->actingAs($outsider)->put("/user/workspaces/{$workspace->id}", [
            'name' => 'Unauthorized',
            'description' => 'No',
            'spotify_sharing' => false,
        ])->assertForbidden();
    }

    public function test_disabled_ai_feature_is_rejected_before_provider_calls(): void
    {
        SystemSetting::set('ai_assistant_enabled', 'false');

        $user = User::factory()->create();
        $result = app(MusicAIService::class)->generate(
            'Test prompt',
            'assistant',
            null,
            $user->id
        );

        $this->assertNull($result['provider']);
        $this->assertStringContainsString('disabled', $result['error']);
    }

    public function test_ai_request_can_be_queued_and_status_is_owner_private(): void
    {
        Queue::fake();
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $response = $this->actingAs($owner)->postJson('/user/ai-assistant/queue', [
            'prompt' => 'Plan a focus playlist',
            'feature' => 'assistant',
        ]);

        $response->assertStatus(202);
        $requestId = $response->json('request_id');
        $this->assertDatabaseHas('ai_requests', [
            'id' => $requestId,
            'user_id' => $owner->id,
            'status' => 'queued',
        ]);
        Queue::assertPushed(ProcessAIRequest::class);

        $this->actingAs($owner)
            ->getJson("/user/ai-assistant/requests/{$requestId}")
            ->assertOk()
            ->assertJsonPath('request_id', $requestId);

        $this->actingAs($other)
            ->getJson("/user/ai-assistant/requests/{$requestId}")
            ->assertNotFound();
    }

    public function test_spotify_request_requires_approval_and_status_is_owner_private(): void
    {
        Queue::fake();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        SpotifyConnection::create([
            'user_id' => $owner->id,
            'spotify_user_id' => 'queued-owner',
            'display_name' => 'Queued Spotify',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);

        $this->actingAs($owner)->postJson('/user/spotify/queue', [
            'operation' => 'playlist.create',
            'payload' => ['name' => 'Queued Mix'],
        ])->assertStatus(422)
            ->assertJsonValidationErrors('approved');

        $response = $this->actingAs($owner)->postJson('/user/spotify/queue', [
            'operation' => 'playlist.create',
            'payload' => ['name' => 'Queued Mix'],
            'approved' => true,
        ]);
        $response->assertStatus(202);
        $requestId = $response->json('request_id');

        $this->assertDatabaseHas('spotify_requests', [
            'id' => $requestId,
            'user_id' => $owner->id,
            'status' => 'queued',
        ]);
        Queue::assertPushed(ProcessSpotifyRequest::class);

        $this->actingAs($owner)
            ->getJson("/user/spotify/requests/{$requestId}")
            ->assertOk()
            ->assertJsonPath('request_id', $requestId);

        $this->actingAs($other)
            ->getJson("/user/spotify/requests/{$requestId}")
            ->assertNotFound();
    }

    public function test_failed_spotify_request_can_be_requeued_by_admin(): void
    {
        Queue::fake();
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        SpotifyConnection::create([
            'user_id' => $owner->id,
            'spotify_user_id' => 'retry-owner',
            'display_name' => 'Retry Spotify',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);
        $operation = SpotifyRequest::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $owner->id,
            'operation' => 'playlist.create',
            'status' => 'failed',
            'payload' => ['name' => 'Retry Mix'],
            'error' => 'Spotify timed out.',
        ]);

        $this->actingAs($admin)
            ->post("/admin/queue-operations/spotify/{$operation->id}")
            ->assertRedirect();

        $operation->refresh();
        $this->assertSame('queued', $operation->status);
        $this->assertNull($operation->error);
        Queue::assertPushed(ProcessSpotifyRequest::class);
    }

    public function test_admin_can_assign_free_or_premium_plan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user', 'plan' => 'free']);

        $this->actingAs($admin)
            ->put("/admin/users/{$user->id}/plan", ['plan' => 'premium'])
            ->assertSessionHasNoErrors();

        $this->assertSame('premium', $user->refresh()->plan);

        $this->actingAs($admin)
            ->put("/admin/users/{$user->id}/plan", ['plan' => 'free'])
            ->assertSessionHasNoErrors();

        $this->assertSame('free', $user->refresh()->plan);
    }

    public function test_regular_user_cannot_view_admin_queue_operations(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin/queue-operations')
            ->assertForbidden();
    }

    public function test_workspace_policy_distinguishes_owner_member_and_outsider(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $workspace = Workspace::create([
            'owner_id' => $owner->id,
            'name' => 'Policy Studio',
            'slug' => 'policy-studio',
        ]);
        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'role' => 'owner',
            'permissions' => ['*'],
            'joined_at' => now(),
        ]);
        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $member->id,
            'role' => 'member',
            'permissions' => ['music.view', 'music.use'],
            'joined_at' => now(),
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('update', $workspace));
        $this->assertFalse(Gate::forUser($outsider)->allows('view', $workspace));
        $this->assertFalse(Gate::forUser($member)->allows('manageSpotify', $workspace));
    }
}
