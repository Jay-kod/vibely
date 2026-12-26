<?php

namespace Tests\Feature;

use App\Models\SpotifyConnection;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminSpotifyConnectionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_connected_accounts_with_their_vibely_users_without_tokens(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create([
            'name' => 'Connected User',
            'email' => 'connected@example.com',
        ]);
        SpotifyConnection::create([
            'user_id' => $user->id,
            'spotify_user_id' => 'spotify-profile-123',
            'display_name' => 'Spotify Profile',
            'access_token' => 'private-access-token',
            'refresh_token' => 'private-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.spotify.accounts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/SpotifyAccounts')
                ->where('stats.total', 1)
                ->where('stats.connected', 1)
                ->where('connections.data.0.spotify_user_id', 'spotify-profile-123')
                ->where('connections.data.0.user.name', 'Connected User')
                ->where('connections.data.0.user.email', 'connected@example.com')
                ->missing('connections.data.0.access_token')
                ->missing('connections.data.0.refresh_token')
            );
    }

    public function test_regular_users_cannot_view_connected_spotify_accounts(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.spotify.accounts.index'))
            ->assertForbidden();
    }

    public function test_admin_can_disconnect_an_account_and_revoke_its_workspace_share(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $workspace = Workspace::create([
            'owner_id' => $user->id,
            'name' => 'Shared Studio',
            'slug' => 'shared-studio',
        ]);
        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'role' => 'owner',
            'permissions' => ['*'],
            'joined_at' => now(),
        ]);
        $connection = $this->createConnection($user);
        $workspace->spotifyConnections()->attach($connection->id, ['authorised_by' => $user->id]);

        $this->actingAs($admin)
            ->post(route('admin.spotify.accounts.disconnect', $connection), ['confirmed' => true])
            ->assertSessionHasNoErrors();

        $connection->refresh();
        $this->assertNotNull($connection->revoked_at);
        $this->assertSame('', $connection->access_token);
        $this->assertSame('', $connection->refresh_token);
        $this->assertNotNull(
            $workspace->spotifyConnections()
                ->wherePivot('spotify_connection_id', $connection->id)
                ->first()?->pivot?->revoked_at
        );
    }

    public function test_admin_can_delete_a_connection_and_its_workspace_share_without_deleting_the_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $workspace = Workspace::create([
            'owner_id' => $user->id,
            'name' => 'Shared Studio',
            'slug' => 'shared-studio',
        ]);
        $connection = $this->createConnection($user);
        $workspace->spotifyConnections()->attach($connection->id, ['authorised_by' => $user->id]);

        $this->actingAs($admin)
            ->delete(route('admin.spotify.accounts.destroy', $connection), ['confirmed' => true])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('spotify_connections', ['id' => $connection->id]);
        $this->assertDatabaseMissing('workspace_spotify_connections', [
            'spotify_connection_id' => $connection->id,
        ]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    private function createConnection(User $user): SpotifyConnection
    {
        return SpotifyConnection::create([
            'user_id' => $user->id,
            'spotify_user_id' => 'spotify-user-'.$user->id,
            'display_name' => 'Spotify User',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);
    }
}
