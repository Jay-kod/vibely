<?php

namespace Tests\Feature;

use App\Models\SpotifyConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SpotifyConnectTest extends TestCase
{
    use RefreshDatabase;

    public function test_connect_button_page_does_not_create_oauth_state_until_connecting(): void
    {
        config([
            'services.spotify.client_id' => 'spotify-client-id',
            'services.spotify.client_secret' => 'spotify-client-secret',
        ]);
        Cache::forget('api_credentials_spotify');
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('user.spotify.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/SpotifyStudio')
                ->missing('authorization_url')
            );

        $this->assertNull(session('spotify_oauth_state'));
    }

    public function test_connect_route_redirects_to_spotify_with_a_fresh_oauth_state(): void
    {
        config([
            'services.spotify.client_id' => 'spotify-client-id',
            'services.spotify.client_secret' => 'spotify-client-secret',
            'services.spotify.redirect_uri' => 'https://vibely.example/user/spotify/callback',
        ]);
        Cache::forget('api_credentials_spotify');
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)
            ->get(route('user.spotify.connect'))
            ->assertRedirect();

        $location = $response->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame('https://accounts.spotify.com/authorize', parse_url($location, PHP_URL_SCHEME) . '://' . parse_url($location, PHP_URL_HOST) . parse_url($location, PHP_URL_PATH));
        $this->assertSame('spotify-client-id', $query['client_id'] ?? null);
        $this->assertSame('https://vibely.example/user/spotify/callback', $query['redirect_uri'] ?? null);
        $this->assertNotEmpty($query['state'] ?? null);
        $response->assertSessionHas('spotify_oauth_state', $query['state']);
    }

    public function test_multiple_open_spotify_authorizations_keep_their_own_valid_states(): void
    {
        config([
            'services.spotify.client_id' => 'spotify-client-id',
            'services.spotify.client_secret' => 'spotify-client-secret',
        ]);
        Cache::forget('api_credentials_spotify');
        $user = User::factory()->create(['email_verified_at' => now()]);

        $firstResponse = $this->actingAs($user)->get(route('user.spotify.connect'));
        parse_str((string) parse_url($firstResponse->headers->get('Location'), PHP_URL_QUERY), $firstQuery);

        $secondResponse = $this->get(route('user.spotify.connect'));
        parse_str((string) parse_url($secondResponse->headers->get('Location'), PHP_URL_QUERY), $secondQuery);

        $this->assertNotSame($firstQuery['state'], $secondQuery['state']);

        Http::fake([
            'https://accounts.spotify.com/api/token' => Http::response([
                'access_token' => 'connected-access-token',
                'refresh_token' => 'connected-refresh-token',
                'scope' => 'user-library-read',
                'expires_in' => 3600,
            ]),
            'https://api.spotify.com/v1/me' => Http::response([
                'id' => 'connected-spotify-account',
                'display_name' => 'Connected Spotify account',
            ]),
        ]);

        $this->get(route('user.spotify.callback', [
            'code' => 'first-single-use-code',
            'state' => $firstQuery['state'],
        ]))
            ->assertRedirect(route('user.spotify.index'))
            ->assertSessionHas('success', 'Spotify account connected.');

        $states = session('spotify_oauth_states', []);
        $this->assertArrayNotHasKey($firstQuery['state'], $states);
        $this->assertArrayHasKey($secondQuery['state'], $states);
    }

    public function test_default_callback_uri_matches_the_local_loopback_address_and_port(): void
    {
        config([
            'services.spotify.client_id' => 'spotify-client-id',
            'services.spotify.client_secret' => 'spotify-client-secret',
            'services.spotify.redirect_uri' => null,
        ]);
        Cache::forget('api_credentials_spotify');
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)
            ->get('http://127.0.0.1:8000/user/spotify/connect')
            ->assertRedirect();

        parse_str(
            (string) parse_url($response->headers->get('Location'), PHP_URL_QUERY),
            $query
        );

        $this->assertSame(
            'http://127.0.0.1:8000/user/spotify/callback',
            $query['redirect_uri'] ?? null
        );
    }

    public function test_connect_route_explains_when_spotify_credentials_are_missing(): void
    {
        config([
            'services.spotify.client_id' => null,
            'services.spotify.client_secret' => null,
        ]);
        Cache::forget('api_credentials_spotify');
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->from(route('user.spotify.index'))
            ->get(route('user.spotify.connect'))
            ->assertRedirect(route('user.spotify.index'))
            ->assertSessionHas('error', 'Configure the Spotify client ID and secret in API Key Manager.');
    }

    public function test_callback_reports_when_spotify_account_is_already_linked_to_another_vibely_user(): void
    {
        config([
            'services.spotify.client_id' => 'spotify-client-id',
            'services.spotify.client_secret' => 'spotify-client-secret',
        ]);
        Cache::forget('api_credentials_spotify');

        $existingUser = User::factory()->create(['email_verified_at' => now()]);
        $userTryingToConnect = User::factory()->create(['email_verified_at' => now()]);
        SpotifyConnection::create([
            'user_id' => $existingUser->id,
            'spotify_user_id' => 'already-linked-account',
            'display_name' => 'Existing Spotify account',
            'access_token' => 'existing-access-token',
            'refresh_token' => 'existing-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);

        Http::fake([
            'https://accounts.spotify.com/api/token' => Http::response([
                'access_token' => 'new-access-token',
                'refresh_token' => 'new-refresh-token',
                'scope' => 'user-library-read',
                'expires_in' => 3600,
            ]),
            'https://api.spotify.com/v1/me' => Http::response([
                'id' => 'already-linked-account',
                'display_name' => 'Existing Spotify account',
            ]),
        ]);

        $this->actingAs($userTryingToConnect)
            ->withSession(['spotify_oauth_state' => 'valid-oauth-state'])
            ->get(route('user.spotify.callback', [
                'code' => 'single-use-code',
                'state' => 'valid-oauth-state',
            ]))
            ->assertRedirect(route('user.spotify.index'))
            ->assertSessionHas(
                'error',
                'This Spotify account is already connected to another Vibely account. Disconnect it there before connecting it here.'
            );

        $this->assertDatabaseMissing('spotify_connections', [
            'user_id' => $userTryingToConnect->id,
        ]);
        $this->assertDatabaseHas('spotify_connections', [
            'user_id' => $existingUser->id,
            'spotify_user_id' => 'already-linked-account',
        ]);
    }

    public function test_callback_reclaims_a_spotify_account_disconnected_from_another_vibely_user(): void
    {
        config([
            'services.spotify.client_id' => 'spotify-client-id',
            'services.spotify.client_secret' => 'spotify-client-secret',
        ]);
        Cache::forget('api_credentials_spotify');

        $previousUser = User::factory()->create(['email_verified_at' => now()]);
        $currentUser = User::factory()->create(['email_verified_at' => now()]);
        SpotifyConnection::create([
            'user_id' => $previousUser->id,
            'spotify_user_id' => 'previously-linked-account',
            'display_name' => 'Previously connected account',
            'access_token' => '',
            'refresh_token' => '',
            'expires_at' => now()->subMinute(),
            'connected_at' => now()->subHour(),
            'revoked_at' => now()->subMinute(),
        ]);

        Http::fake([
            'https://accounts.spotify.com/api/token' => Http::response([
                'access_token' => 'new-access-token',
                'refresh_token' => 'new-refresh-token',
                'scope' => 'user-library-read',
                'expires_in' => 3600,
            ]),
            'https://api.spotify.com/v1/me' => Http::response([
                'id' => 'previously-linked-account',
                'display_name' => 'Reconnected Spotify account',
            ]),
        ]);

        $this->actingAs($currentUser)
            ->withSession(['spotify_oauth_state' => 'valid-oauth-state'])
            ->get(route('user.spotify.callback', [
                'code' => 'single-use-code',
                'state' => 'valid-oauth-state',
            ]))
            ->assertRedirect(route('user.spotify.index'))
            ->assertSessionHas('success', 'Spotify account connected.');

        $this->assertDatabaseHas('spotify_connections', [
            'user_id' => $currentUser->id,
            'spotify_user_id' => 'previously-linked-account',
            'revoked_at' => null,
        ]);
        $this->assertDatabaseMissing('spotify_connections', [
            'user_id' => $previousUser->id,
            'spotify_user_id' => 'previously-linked-account',
        ]);
    }
}
