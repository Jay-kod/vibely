<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\SearchController;
use App\Http\Controllers\User\CardController;
use App\Http\Controllers\User\SavedSongController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\ApiKeyController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\SystemSettingsController;
use App\Http\Controllers\Admin\SupportTicketController;
use App\Http\Controllers\Admin\AdminAccountController;
use Illuminate\Support\Facades\Route;

// ════════════════════════════════════════════════════════════
// ZONE 1 — PUBLIC PAGES (P1–P14)
// ════════════════════════════════════════════════════════════

Route::get('/', [HomeController::class, 'index'])->name('home');                      // P1 Landing
Route::get('/about', [PageController::class, 'about'])->name('about');                // P2 About
Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');           // P3 Pricing
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');             // P4 Blog
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/contact', [ContactController::class, 'index'])->name('contact.index');    // P5 Contact
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');           // P13
Route::get('/terms', [PageController::class, 'terms'])->name('terms');                 // P14

// Auth pages (P6–P10) are handled by Breeze in routes/auth.php

// ════════════════════════════════════════════════════════════
// ZONE 2 — USER PAGES (P15–P21)
// ════════════════════════════════════════════════════════════

Route::middleware(['auth', 'verified', 'not_suspended'])->prefix('user')->name('user.')->group(function () {
    // P15 — Song Search (Main App)
    Route::get('/search', [SearchController::class, 'index'])->name('search');
    Route::get('/recent-songs', [\App\Http\Controllers\User\RecentSongsController::class, 'index'])->name('recent-songs');
    Route::get('/trending', [\App\Http\Controllers\User\TrendingSongsController::class, 'index'])->name('trending');
    Route::get('/api/search', [SearchController::class, 'search'])->name('search.query');
    Route::get('/api/song/{id}', [SearchController::class, 'show'])->name('search.show');
    Route::post('/api/search/log', [SearchController::class, 'logSearch'])->name('search.log');

    // P16 — Card Editor
    Route::get('/card/create', [CardController::class, 'create'])->name('card.create');
    Route::post('/card', [CardController::class, 'store'])->name('card.store');
    Route::post('/card/ai-caption', [CardController::class, 'generateCaption'])->name('card.caption');
    Route::get('/card/{card}', [CardController::class, 'show'])->name('card.show');

    // Stems (AI Split — Local Spleeter)
    Route::post('/api/stems/split', [\App\Http\Controllers\User\StemController::class, 'split'])->name('stems.split');

    // P17 — User Dashboard / Home
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // P18 — Card History
    Route::get('/cards', [CardController::class, 'index'])->name('cards.index');
    Route::delete('/card/{card}', [CardController::class, 'destroy'])->name('card.destroy');

    // P19 — Saved Songs
    Route::get('/saved-songs', [SavedSongController::class, 'index'])->name('saved-songs.index');
    Route::post('/saved-songs', [SavedSongController::class, 'store'])->name('saved-songs.store');
    Route::delete('/saved-songs/{savedSong}', [SavedSongController::class, 'destroy'])->name('saved-songs.destroy');

    // P20 — Profile Settings
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Notifications
    Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'userIndex'])->name('notifications.index');
    Route::post('notifications/mark-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-read');
    Route::post('notifications/{id}/mark-read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.mark-single-read');

    // P21 — Billing / Upgrade
    Route::get('/upgrade', function () {
        return \Inertia\Inertia::render('User/Upgrade');
    })->name('upgrade');
});

// ════════════════════════════════════════════════════════════
// ZONE 3 — ADMIN PAGES (P22–P28)
// ════════════════════════════════════════════════════════════

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // P22 — Admin Dashboard Home
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // P23 — API Key Manager
    Route::get('/api-keys', [ApiKeyController::class, 'index'])->name('api-keys.index');
    Route::post('/api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
    Route::put('/api-keys/{apiKey}', [ApiKeyController::class, 'update'])->name('api-keys.update');
    Route::post('/api-keys/{apiKey}/test', [ApiKeyController::class, 'test'])->name('api-keys.test');

    // P24 — User Management
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('users.show');
    Route::put('users/{user}/suspend', [UserManagementController::class, 'suspend'])->name('users.suspend');
    Route::put('users/{user}/unsuspend', [UserManagementController::class, 'unsuspend'])->name('users.unsuspend');
    
    // Notifications
    Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'adminIndex'])->name('notifications.index');
    Route::post('notifications/mark-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-read');
    Route::post('notifications/{id}/mark-read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.mark-single-read');

    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::put('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');

    // P25 — Analytics
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // P26 — System Settings
    Route::get('/settings', [SystemSettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SystemSettingsController::class, 'update'])->name('settings.update');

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
