<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\SpotifyConnection;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use App\Services\EntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PremiumFeatureLockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SystemSetting::set('premium_rollout_mode', 'everyone');
    }

    public function test_free_user_is_blocked_from_ai_assistant_apis_with_403_json(): void
    {
        $user = User::factory()->create(['plan' => 'free']);

        $this->actingAs($user)
            ->postJson(route('user.ai.generate'), ['message' => 'Suggest songs'])
            ->assertStatus(403)
            ->assertJson([
                'code' => 'premium_required',
                'feature' => EntitlementService::FEATURE_AI_ASSISTANT,
            ]);

        $this->actingAs($user)
            ->postJson(route('user.ai.playlist-proposal'), ['theme' => 'Focus'])
            ->assertStatus(403)
            ->assertJson(['code' => 'premium_required']);

        $this->actingAs($user)
            ->postJson(route('user.ai.mood-genre-proposal'), [
                'goal' => 'Study',
                'mood' => 'Calm',
                'genre' => 'Ambient',
                'track_count' => 5,
            ])
            ->assertStatus(403)
            ->assertJson(['code' => 'premium_required']);

        $this->actingAs($user)
            ->postJson(route('user.ai.queue'), ['prompt' => 'Queue test'])
            ->assertStatus(403)
            ->assertJson(['code' => 'premium_required']);

        // Read-only AI Assistant page stays accessible so users see locked state.
        $this->actingAs($user)
            ->get(route('user.ai.index'))
            ->assertOk();
    }

    public function test_free_user_is_blocked_from_stem_splitting_with_403_json(): void
    {
        $user = User::factory()->create(['plan' => 'free']);
        $audio = UploadedFile::fake()->create('clip.mp3', 100, 'audio/mpeg');

        $this->actingAs($user)
            ->postJson(route('user.stems.split'), ['audio' => $audio])
            ->assertStatus(403)
            ->assertJson([
                'code' => 'premium_required',
                'feature' => EntitlementService::FEATURE_STEM_SPLITTING,
            ]);
    }

    public function test_premium_user_can_access_gated_ai_and_stem_endpoints(): void
    {
        Queue::fake();
        Storage::fake('local');

        $user = User::factory()->create(['plan' => 'free']);
        app(EntitlementService::class)->grantManualPremium($user, null, 'Active Premium');

        $this->actingAs($user)
            ->postJson(route('user.ai.queue'), ['prompt' => 'Plan a playlist'])
            ->assertStatus(202)
            ->assertJsonStructure(['request_id', 'status']);

        $audio = UploadedFile::fake()->create('clip.mp3', 100, 'audio/mpeg');
        $this->actingAs($user)
            ->postJson(route('user.stems.split'), ['audio' => $audio])
            ->assertStatus(202)
            ->assertJsonStructure(['job_id', 'status', 'status_url']);
    }

    public function test_free_user_ai_caption_returns_fallback_without_calling_provider(): void
    {
        Http::fake();
        $user = User::factory()->create(['plan' => 'free']);

        $this->actingAs($user)
            ->postJson(route('user.card.caption'), [
                'song_title' => 'Midnight City',
                'artist' => 'M83',
                'platform' => 'instagram',
            ])
            ->assertOk()
            ->assertJson([
                'is_ai' => false,
                'premium_required' => true,
            ])
            ->assertJsonStructure(['caption', 'upgrade_url', 'message']);

        Http::assertNothingSent();
    }

    public function test_free_user_is_blocked_from_spotify_bulk_routes_while_personal_pages_stay_open(): void
    {
        $user = User::factory()->create(['plan' => 'free']);

        $this->actingAs($user)
            ->getJson(route('user.spotify.playlists.duplicates.show', 'pl_123'))
            ->assertStatus(403)
            ->assertJson([
                'code' => 'premium_required',
                'feature' => EntitlementService::FEATURE_SPOTIFY_BULK,
            ]);

        $this->actingAs($user)
            ->deleteJson(route('user.spotify.playlists.duplicates.destroy', 'pl_123'), ['approved' => true])
            ->assertStatus(403)
            ->assertJson(['code' => 'premium_required']);

        $this->actingAs($user)
            ->postJson(route('user.spotify.playlists.duplicate', 'pl_123'), ['approved' => true])
            ->assertStatus(403)
            ->assertJson(['code' => 'premium_required']);

        $this->actingAs($user)
            ->postJson(route('user.spotify.queue'), [
                'operation' => 'playlist.create',
                'payload' => ['name' => 'Mix'],
                'approved' => true,
            ])
            ->assertStatus(403)
            ->assertJson(['code' => 'premium_required']);

        // Existing saved songs, search, card history stay accessible.
        $this->actingAs($user)->get(route('user.saved-songs.index'))->assertOk();
        $this->actingAs($user)->get(route('user.cards.index'))->assertOk();
        $this->actingAs($user)->get(route('user.search'))->assertOk();
    }

    public function test_workspace_collaboration_checks_workspace_owner_entitlement(): void
    {
        Mail::fake();

        $freeOwner = User::factory()->create(['plan' => 'free']);
        $premiumAdminMember = User::factory()->create(['plan' => 'free']);
        app(EntitlementService::class)->grantManualPremium($premiumAdminMember, null, 'Member has Premium');

        $workspace = Workspace::create([
            'owner_id' => $freeOwner->id,
            'name' => 'Collab Space',
            'slug' => 'collab-space-' . $freeOwner->id,
            'settings' => ['spotify_sharing' => true],
        ]);
        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $freeOwner->id,
            'role' => 'owner',
            'permissions' => ['*'],
            'joined_at' => now(),
        ]);
        WorkspaceMembership::create([
            'workspace_id' => $workspace->id,
            'user_id' => $premiumAdminMember->id,
            'role' => 'administrator',
            'permissions' => ['*'],
            'joined_at' => now(),
        ]);

        SpotifyConnection::create([
            'user_id' => $freeOwner->id,
            'spotify_user_id' => 'sp_owner_1',
            'access_token' => 'token',
            'refresh_token' => 'refresh',
            'expires_at' => now()->addHour(),
        ]);

        // Even a Premium administrator cannot invite/share into a workspace whose OWNER is Free.
        $this->actingAs($premiumAdminMember)
            ->postJson(route('user.workspaces.invitations.store', $workspace), [
                'email' => 'new@example.com',
                'role' => 'member',
            ])
            ->assertStatus(403)
            ->assertJson(['code' => 'premium_required']);

        $this->actingAs($freeOwner)
            ->postJson(route('user.workspaces.spotify.share', $workspace))
            ->assertStatus(403)
            ->assertJson(['code' => 'premium_required']);

        // Creating and viewing workspaces remain Free.
        $this->actingAs($freeOwner)
            ->post(route('user.workspaces.store'), ['name' => 'Second Free Workspace'])
            ->assertSessionHasNoErrors();

        // Once the owner has Premium, collaboration succeeds.
        app(EntitlementService::class)->grantManualPremium($freeOwner, null, 'Upgraded');

        $this->actingAs($freeOwner)
            ->post(route('user.workspaces.invitations.store', $workspace), [
                'email' => 'new@example.com',
                'role' => 'member',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($freeOwner)
            ->post(route('user.workspaces.spotify.share', $workspace))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }

    public function test_daily_card_limits_are_enforced_for_both_free_and_premium(): void
    {
        SystemSetting::set('free_daily_card_limit', '2');
        SystemSetting::set('premium_daily_card_limit', '3');

        $freeUser = User::factory()->create([
            'plan' => 'free',
            'daily_card_count' => 2,
            'daily_card_reset_date' => now()->toDateString(),
        ]);
        // Give user an existing card to bypass first-card readiness check.
        Card::create([
            'user_id' => $freeUser->id,
            'song_title' => 'Existing',
            'artist' => 'Artist',
            'platform' => 'instagram',
            'theme' => 'default',
        ]);

        $this->actingAs($freeUser)
            ->postJson(route('user.card.store'), [
                'song_title' => 'Blocked Free',
                'artist' => 'Artist',
                'platform' => 'instagram',
                'theme' => 'default',
            ])
            ->assertStatus(429)
            ->assertJson([
                'code' => 'premium_required',
                'limit' => 2,
            ]);

        $premiumUser = User::factory()->create([
            'plan' => 'free',
            'daily_card_count' => 2,
            'daily_card_reset_date' => now()->toDateString(),
        ]);
        app(EntitlementService::class)->grantManualPremium($premiumUser, null, 'Test Premium');
        Card::create([
            'user_id' => $premiumUser->id,
            'song_title' => 'Existing',
            'artist' => 'Artist',
            'platform' => 'instagram',
            'theme' => 'default',
        ]);

        // 3rd card allowed for Premium (limit 3)
        $this->actingAs($premiumUser)
            ->postJson(route('user.card.store'), [
                'song_title' => 'Allowed 3rd',
                'artist' => 'Artist',
                'platform' => 'instagram',
                'theme' => 'default',
            ])
            ->assertStatus(201);

        // 4th card blocked for Premium (limit 3)
        $this->actingAs($premiumUser)
            ->postJson(route('user.card.store'), [
                'song_title' => 'Blocked 4th',
                'artist' => 'Artist',
                'platform' => 'instagram',
                'theme' => 'default',
            ])
            ->assertStatus(429)
            ->assertJson([
                'code' => 'daily_limit_reached',
                'limit' => 3,
            ]);
    }
}
