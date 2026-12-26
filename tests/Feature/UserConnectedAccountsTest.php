<?php

namespace Tests\Feature;

use App\Models\SpotifyConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserConnectedAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_their_spotify_connection_without_loading_spotify_api_data_or_exposing_tokens(): void
    {
        $user = User::factory()->create();
        SpotifyConnection::create([
            'user_id' => $user->id,
            'spotify_user_id' => 'spotify-profile-123',
            'display_name' => 'Spotify Profile',
            'access_token' => 'private-access-token',
            'refresh_token' => 'private-refresh-token',
            'scopes' => 'user-library-read playlist-read-private',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);
        Http::fake();

        $this->actingAs($user)
            ->get(route('user.connected-accounts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/ConnectedAccounts')
                ->where('connection.display_name', 'Spotify Profile')
                ->where('connection.spotify_user_id', 'spotify-profile-123')
                ->where('connection.revoked_at', null)
                ->where('connection.scopes.0', 'user-library-read')
                ->where('connection.scopes.1', 'playlist-read-private')
                ->missing('connection.access_token')
                ->missing('connection.refresh_token')
            );

        Http::assertNothingSent();
    }

    public function test_user_can_open_the_connected_accounts_page_without_a_spotify_connection(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.connected-accounts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/ConnectedAccounts')
                ->where('connection', null)
            );
    }

    public function test_disconnecting_from_the_connected_accounts_page_returns_to_that_page(): void
    {
        $user = User::factory()->create();
        $connection = SpotifyConnection::create([
            'user_id' => $user->id,
            'spotify_user_id' => 'spotify-profile-456',
            'display_name' => 'Spotify Profile',
            'access_token' => 'private-access-token',
            'refresh_token' => 'private-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);

        $this->actingAs($user)
            ->from(route('user.connected-accounts.index'))
            ->post(route('user.spotify.disconnect'), ['confirmed' => true])
            ->assertRedirect(route('user.connected-accounts.index'))
            ->assertSessionHas('success', 'Spotify account disconnected.');

        $this->assertNotNull($connection->fresh()->revoked_at);
        $this->assertSame('', $connection->fresh()->access_token);
        $this->assertSame('', $connection->fresh()->refresh_token);
    }
}
