<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\ApiKeyController;
use App\Http\Controllers\Admin\BrevoEmailController;
use App\Http\Controllers\Admin\GeminiAdminController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\PlanSettingsController;
use App\Http\Controllers\Admin\QueueAdminController;
use App\Http\Controllers\Admin\SpotifyAdminController;
use App\Http\Controllers\Admin\SpotifyConnectionAdminController;
use App\Http\Controllers\Admin\SupportTicketController;
use App\Http\Controllers\Admin\SystemSettingsController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\WorkspaceAdminController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\User\AIController;
use App\Http\Controllers\User\BillingController;
use App\Http\Controllers\User\CardController;
use App\Http\Controllers\User\ConnectedAccountsController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\RecentSongsController;
use App\Http\Controllers\User\SavedSongController;
use App\Http\Controllers\User\SearchController;
use App\Http\Controllers\User\SpotifyController;
use App\Http\Controllers\User\StemController;
use App\Http\Controllers\User\TrendingSongsController;
use App\Http\Controllers\User\WorkspaceController;
use App\Http\Controllers\Webhook\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// ════════════════════════════════════════════════════════════
// ZONE 1 — PUBLIC PAGES (P1–P14)
// ════════════════════════════════════════════════════════════

Route::get('/', [HomeController::class, 'index'])->name('home');                      // P1 Landing
Route::get('/about', [PageController::class, 'about'])->name('about');                // P2 About
Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');           // P3 Pricing
Route::get('/contact', [ContactController::class, 'index'])->name('contact.index');    // P5 Contact
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,10')->name('contact.store');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');           // P13
Route::get('/terms', [PageController::class, 'terms'])->name('terms');                 // P14

Route::get('/dashboard', fn () => redirect()->route('user.dashboard'));
Route::get('/profile', fn () => redirect()->route('user.profile.edit'));

// Auth pages (P6–P10) are handled by Breeze in routes/auth.php

// ════════════════════════════════════════════════════════════
// ZONE 2 — USER PAGES (P15–P21)
// ════════════════════════════════════════════════════════════

Route::middleware(['auth', 'not_suspended', 'user'])->prefix('user')->name('user.')->group(function () {
    // P15 — Song Search (Main App)
    Route::get('/search', [SearchController::class, 'index'])->name('search');
    Route::get('/recent-songs', [RecentSongsController::class, 'index'])->name('recent-songs');
    Route::get('/trending', [TrendingSongsController::class, 'index'])->name('trending');
    Route::get('/api/search', [SearchController::class, 'search'])->middleware('throttle:60,1')->name('search.query');
    Route::get('/api/song/{id}', [SearchController::class, 'show'])->middleware('throttle:30,1')->name('search.show');
    Route::post('/api/search/log', [SearchController::class, 'logSearch'])->middleware('throttle:30,1')->name('search.log');

    // P16 — Card Editor
    Route::get('/card/create', [CardController::class, 'create'])->name('card.create');
    Route::get('/card/readiness', [CardController::class, 'readiness'])->name('card.readiness');
    Route::post('/card', [CardController::class, 'store'])->name('card.store');
    Route::post('/card/ai-caption', [CardController::class, 'generateCaption'])->middleware('throttle:10,1')->name('card.caption');
    Route::get('/card/{card}', [CardController::class, 'show'])->name('card.show');

    // Stems are uploaded privately and processed by the queue worker.
    Route::post('/api/stems/split', [StemController::class, 'split'])
        ->middleware(['premium:stem_splitting', 'throttle:3,1'])
        ->name('stems.split');
    Route::get('/api/stems/{separation}', [StemController::class, 'status'])
        ->name('stems.status');

    // P17 — User Dashboard / Home
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // P18 — Card History
    Route::get('/cards', [CardController::class, 'index'])->name('cards.index');
    Route::delete('/card/{card}', [CardController::class, 'destroy'])->name('card.destroy');

    // P19 — Saved Songs
    Route::get('/saved-songs', [SavedSongController::class, 'index'])->name('saved-songs.index');
    Route::post('/saved-songs', [SavedSongController::class, 'store'])->name('saved-songs.store');
    Route::delete('/saved-songs/{savedSong}', [SavedSongController::class, 'destroy'])->name('saved-songs.destroy');

    // Workspaces
    Route::get('/workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
    Route::post('/workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
    Route::put('/workspaces/{workspace}', [WorkspaceController::class, 'updateSettings'])->name('workspaces.update');
    Route::post('/workspaces/{workspace}/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');
    Route::post('/workspaces/{workspace}/invitations', [WorkspaceController::class, 'invite'])->name('workspaces.invitations.store');
    Route::post('/workspace-invitations/{token}/accept', [WorkspaceController::class, 'acceptInvitation'])->name('workspaces.invitations.accept');
    Route::post('/workspace-invitations/{token}/reject', [WorkspaceController::class, 'rejectInvitation'])->name('workspaces.invitations.reject');
    Route::get('/workspace-invitations/{token}', [WorkspaceController::class, 'showInvitation'])->name('workspaces.invitations.show');
    Route::put('/workspaces/{workspace}/memberships/{membership}', [WorkspaceController::class, 'updateMember'])->name('workspaces.memberships.update');
    Route::delete('/workspaces/{workspace}/memberships/{membership}', [WorkspaceController::class, 'removeMember'])->name('workspaces.memberships.destroy');
    Route::post('/workspaces/{workspace}/spotify/share', [WorkspaceController::class, 'shareSpotify'])->name('workspaces.spotify.share');
    Route::delete('/workspaces/{workspace}/spotify', [WorkspaceController::class, 'revokeSpotify'])->name('workspaces.spotify.revoke');

    // Connected accounts
    Route::get('/connected-accounts', [ConnectedAccountsController::class, 'index'])->name('connected-accounts.index');

    // Spotify Studio
    Route::get('/spotify', [SpotifyController::class, 'index'])->name('spotify.index');
    Route::get('/spotify/connect', [SpotifyController::class, 'connect'])->name('spotify.connect');
    Route::get('/spotify/callback', [SpotifyController::class, 'callback'])->name('spotify.callback');
    Route::post('/spotify/disconnect', [SpotifyController::class, 'disconnect'])->middleware('throttle:10,1')->name('spotify.disconnect');
    Route::post('/spotify/refresh', [SpotifyController::class, 'refresh'])->middleware('throttle:10,1')->name('spotify.refresh');
    Route::post('/spotify/playlists', [SpotifyController::class, 'createPlaylist'])->middleware('throttle:10,1')->name('spotify.playlists.store');
    Route::get('/spotify/liked-tracks', [SpotifyController::class, 'likedTracks'])->middleware('throttle:30,1')->name('spotify.liked-tracks');
    Route::get('/spotify/playlists/{playlist}', [SpotifyController::class, 'playlistDetails'])->name('spotify.playlists.show');
    Route::put('/spotify/playlists/{playlist}', [SpotifyController::class, 'updatePlaylist'])->middleware('throttle:10,1')->name('spotify.playlists.update');
    Route::post('/spotify/playlists/{playlist}/tracks', [SpotifyController::class, 'updateTracks'])->middleware('throttle:10,1')->name('spotify.playlists.tracks.store');
    Route::put('/spotify/playlists/{playlist}/tracks/reorder', [SpotifyController::class, 'reorderTrack'])->middleware('throttle:10,1')->name('spotify.playlists.tracks.reorder');
    Route::delete('/spotify/playlists/{playlist}/tracks', [SpotifyController::class, 'removeTracks'])->middleware('throttle:10,1')->name('spotify.playlists.tracks.destroy');
    Route::put('/spotify/albums/{album}/alias', [SpotifyController::class, 'updateAlbumAlias'])->middleware('throttle:30,1')->name('spotify.albums.alias.update');
    Route::delete('/spotify/albums/{album}/alias', [SpotifyController::class, 'deleteAlbumAlias'])->middleware('throttle:30,1')->name('spotify.albums.alias.destroy');
    Route::get('/spotify/playlists/{playlist}/duplicates', [SpotifyController::class, 'duplicateTracks'])->middleware(['premium:spotify_bulk', 'throttle:10,1'])->name('spotify.playlists.duplicates.show');
    Route::delete('/spotify/playlists/{playlist}/duplicates', [SpotifyController::class, 'removeDuplicateTracks'])->middleware(['premium:spotify_bulk', 'throttle:10,1'])->name('spotify.playlists.duplicates.destroy');
    Route::post('/spotify/playlists/{playlist}/duplicate', [SpotifyController::class, 'duplicatePlaylist'])->middleware(['premium:spotify_bulk', 'throttle:10,1'])->name('spotify.playlists.duplicate');
    Route::post('/spotify/queue', [SpotifyController::class, 'queue'])->middleware(['premium:spotify_bulk', 'throttle:10,1'])->name('spotify.queue');
    Route::get('/spotify/requests/{spotifyRequest}', [SpotifyController::class, 'status'])->name('spotify.request-status');

    // AI Assistant
    Route::get('/ai-assistant', [AIController::class, 'index'])->name('ai.index');
    Route::post('/ai-assistant/generate', [AIController::class, 'generate'])->middleware(['premium:ai_assistant', 'throttle:10,1'])->name('ai.generate');
    Route::post('/ai-assistant/playlist-proposal', [AIController::class, 'playlistProposal'])->middleware(['premium:ai_assistant', 'throttle:10,1'])->name('ai.playlist-proposal');
    Route::post('/ai-assistant/mood-genre-proposal', [AIController::class, 'moodGenreProposal'])->middleware(['premium:ai_assistant', 'throttle:10,1'])->name('ai.mood-genre-proposal');
    Route::post('/ai-assistant/queue', [AIController::class, 'queue'])->middleware(['premium:ai_assistant', 'throttle:10,1'])->name('ai.queue');
    Route::get('/ai-assistant/requests/{aiRequest}', [AIController::class, 'status'])->name('ai.request-status');

    // P20 — Profile Settings
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/deactivate', [ProfileController::class, 'deactivate'])->name('profile.deactivate');

    // Notifications
    Route::get('notifications', [NotificationController::class, 'userIndex'])->name('notifications.index');
    Route::post('notifications/mark-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-read');
    Route::post('notifications/{id}/mark-read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-single-read');

    // P21 — Billing / Upgrade
    Route::get('/upgrade', [BillingController::class, 'index'])->name('upgrade');
    Route::post('/billing/checkout', [BillingController::class, 'checkout'])->middleware('throttle:10,1')->name('billing.checkout');
    Route::get('/billing/status', [BillingController::class, 'status'])->name('billing.status');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->middleware('throttle:10,1')->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->middleware('throttle:10,1')->name('billing.cancel');
    Route::post('/billing/resume', [BillingController::class, 'resume'])->middleware('throttle:10,1')->name('billing.resume');
});

Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle'])->name('webhooks.stripe');

Route::get('/user/stems/{stemSeparation}/{stemName}', [StemController::class, 'download'])
    ->middleware('signed')
    ->name('user.stems.download');

// ════════════════════════════════════════════════════════════
// ZONE 3 — ADMIN PAGES (P22–P28)
// ════════════════════════════════════════════════════════════

Route::middleware(['auth', 'admin', 'admin_verified'])->prefix('admin')->name('admin.')->group(function () {
    // P22 — Admin Dashboard Home
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // P23 — API Key Manager
    Route::get('/api-keys', [ApiKeyController::class, 'index'])->name('api-keys.index');
    Route::get('/api-keys/{service}', [ApiKeyController::class, 'showService'])->name('api-keys.show');
    Route::post('/api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
    Route::put('/api-keys/{apiKey}', [ApiKeyController::class, 'update'])->name('api-keys.update');
    Route::post('/api-keys/{apiKey}/test', [ApiKeyController::class, 'test'])->name('api-keys.test');
    Route::get('/brevo-email', [BrevoEmailController::class, 'index'])->name('brevo.index');
    Route::put('/brevo-email', [BrevoEmailController::class, 'update'])->name('brevo.update');
    Route::post('/brevo-email/test-connection', [BrevoEmailController::class, 'testConnection'])->name('brevo.test-connection');
    Route::post('/brevo-email/test-send', [BrevoEmailController::class, 'testSend'])->name('brevo.test-send');
    Route::post('/brevo-email/test-delivery-status', [BrevoEmailController::class, 'testDeliveryStatus'])->name('brevo.test-delivery-status');
    Route::get('/gemini', [GeminiAdminController::class, 'index'])->name('gemini.index');
    Route::put('/gemini', [GeminiAdminController::class, 'update'])->name('gemini.update');
    Route::get('/spotify', [SpotifyAdminController::class, 'index'])->name('spotify.index');
    Route::get('/spotify/accounts', [SpotifyConnectionAdminController::class, 'index'])->name('spotify.accounts.index');
    Route::post('/spotify/accounts/{spotifyConnection}/disconnect', [SpotifyConnectionAdminController::class, 'disconnect'])->name('spotify.accounts.disconnect');
    Route::delete('/spotify/accounts/{spotifyConnection}', [SpotifyConnectionAdminController::class, 'destroy'])->name('spotify.accounts.destroy');
    Route::get('/workspaces', [WorkspaceAdminController::class, 'index'])->name('workspaces.index');
    Route::get('/workspaces/{workspace}', [WorkspaceAdminController::class, 'show'])->name('workspaces.show');
    Route::get('/queue-operations', [QueueAdminController::class, 'index'])->name('queue.index');
    Route::post('/queue-operations/{type}/{operation}', [QueueAdminController::class, 'retry'])->name('queue.retry');
    Route::get('/operations', [OperationsController::class, 'index'])->name('operations.index');

    // P24 — User Management
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('users.show');
    Route::put('users/{user}/suspend', [UserManagementController::class, 'suspend'])->name('users.suspend');
    Route::put('users/{user}/unsuspend', [UserManagementController::class, 'unsuspend'])->name('users.unsuspend');
    Route::put('/users/{user}/plan', [UserManagementController::class, 'updatePlan'])->name('users.plan');
    Route::post('/users/{user}/manual-grant', [UserManagementController::class, 'grantManualPremium'])->name('users.manual-grant.store');
    Route::delete('/users/{user}/manual-grant', [UserManagementController::class, 'revokeManualPremium'])->name('users.manual-grant.destroy');
    Route::put('/users/{user}/unverify-email', [UserManagementController::class, 'unverifyEmail'])->name('users.unverify-email');

    // Notifications
    Route::get('notifications', [NotificationController::class, 'adminIndex'])->name('notifications.index');
    Route::post('notifications/mark-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-read');
    Route::post('notifications/{id}/mark-read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-single-read');

    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::put('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');

    // P25 — Analytics
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // P26 — System Settings
    Route::get('/settings', [SystemSettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SystemSettingsController::class, 'update'])->name('settings.update');
    Route::get('/plans', [PlanSettingsController::class, 'index'])->name('plans.index');
    Route::put('/plans', [PlanSettingsController::class, 'update'])->name('plans.update');

    // P27 — Support Tickets
    Route::get('/support', [SupportTicketController::class, 'index'])->name('support.index');
    Route::get('/support/{ticket}', [SupportTicketController::class, 'show'])->name('support.show');
    Route::put('/support/{ticket}/reply', [SupportTicketController::class, 'reply'])->name('support.reply');
    Route::put('/support/{ticket}/status', [SupportTicketController::class, 'updateStatus'])->name('support.status');

    // P28 — Admin Account Manager (Super Admin Only)
    Route::middleware('super_admin')->group(function () {
        Route::get('/accounts', [AdminAccountController::class, 'index'])->name('accounts.index');
        Route::post('/accounts', [AdminAccountController::class, 'store'])->name('accounts.store');
        Route::put('/accounts/{user}', [AdminAccountController::class, 'update'])->name('accounts.update');
        Route::delete('/accounts/{user}', [AdminAccountController::class, 'destroy'])->name('accounts.destroy');
    });
});

require __DIR__.'/auth.php';
