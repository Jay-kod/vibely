<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CardCreationReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config()->set('services.spotify.client_id', null);
        config()->set('services.spotify.client_secret', null);
        config()->set('services.lastfm.api_key', null);
    }

    public function test_first_card_requires_a_reachable_catalog_provider_and_returns_setup_directions(): void
    {
        Http::fake(['*' => Http::response([], 503)]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('user.card.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/CardEditor')
                ->where('requiresCatalogConnection', true));

        $this->actingAs($user)
            ->getJson(route('user.card.readiness'))
            ->assertOk()
            ->assertJsonPath('required', true)
            ->assertJsonPath('ready', false)
            ->assertJsonPath('providers.itunes.status', 'unavailable')
            ->assertJsonPath('providers.deezer.status', 'unavailable')
            ->assertJsonCount(3, 'directions');

        $response = $this->actingAs($user)
            ->postJson(route('user.card.store'), $this->cardPayload());

        $response->assertStatus(503)
            ->assertJsonPath('setup.ready', false)
            ->assertJsonPath('setup.providers.itunes.status', 'unavailable');
        $this->assertNotEmpty($response->json('setup.directions'));

        $this->assertDatabaseCount('cards', 0);
    }

    public function test_public_itunes_search_is_enough_when_spotify_is_not_configured(): void
    {
        Http::fake([
            'itunes.apple.com/*' => Http::response(['results' => []]),
            '*' => Http::response([], 503),
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->getJson(route('user.card.readiness'))
            ->assertOk()
            ->assertJsonPath('ready', true)
            ->assertJsonPath('providers.itunes.status', 'connected')
            ->assertJsonPath('providers.lastfm.status', 'not_required');

        $this->actingAs($user)
            ->postJson(route('user.card.store'), $this->cardPayload())
            ->assertCreated();

        $this->assertDatabaseCount('cards', 1);
    }

    public function test_public_deezer_search_is_enough_without_lastfm_or_spotify(): void
    {
        Http::fake([
            'itunes.apple.com/*' => Http::response(['results' => []], 503),
            'api.deezer.com/search*' => Http::response(['data' => []]),
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->getJson(route('user.card.readiness'))
            ->assertOk()
            ->assertJsonPath('ready', true)
            ->assertJsonPath('providers.deezer.status', 'connected')
            ->assertJsonPath('providers.lastfm.status', 'not_required');

        $this->actingAs($user)
            ->postJson(route('user.card.store'), $this->cardPayload())
            ->assertCreated();

        $this->assertDatabaseCount('cards', 1);
    }

    public function test_users_with_existing_cards_are_not_blocked_by_a_catalog_outage(): void
    {
        Http::fake(['*' => Http::response([], 503)]);
        $user = User::factory()->create(['email_verified_at' => now()]);
        Card::create([
            'user_id' => $user->id,
            'song_title' => 'Existing song',
            'artist' => 'Existing artist',
            'platform' => 'tiktok',
            'theme' => 'dark_wave',
        ]);

        $this->actingAs($user)
            ->postJson(route('user.card.store'), $this->cardPayload())
            ->assertCreated();

        $this->assertDatabaseCount('cards', 2);
    }

    private function cardPayload(): array
    {
        return [
            'song_title' => 'New song',
            'artist' => 'New artist',
            'platform' => 'tiktok',
            'theme' => 'dark_wave',
        ];
    }
}
