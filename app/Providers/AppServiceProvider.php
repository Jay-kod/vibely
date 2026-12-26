<?php

namespace App\Providers;

use App\Mail\Transport\BrevoApiTransport;
use App\Models\Card;
use App\Models\SavedSong;
use App\Models\SystemSetting;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use App\Policies\CardPolicy;
use App\Policies\SavedSongPolicy;
use App\Policies\WorkspaceMembershipPolicy;
use App\Policies\WorkspacePolicy;
use App\Services\SpleeterStemSeparator;
use App\Services\StemSeparator;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(StemSeparator::class, SpleeterStemSeparator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);
        Mail::extend('brevo', fn () => new BrevoApiTransport);

        try {
            $brevoEnabled = filter_var(SystemSetting::get('brevo_email_enabled', 'false'), FILTER_VALIDATE_BOOLEAN);
            $brevoSenderEmail = $brevoEnabled
                ? SystemSetting::get('brevo_sender_email', config('mail.from_fallback.address'))
                : config('mail.from_fallback.address', config('mail.from.address'));
            $brevoSenderName = $brevoEnabled
                ? SystemSetting::get('brevo_sender_name', config('mail.from_fallback.name'))
                : config('mail.from_fallback.name', config('mail.from.name'));
        } catch (\Throwable) {
            $brevoEnabled = false;
            $brevoSenderEmail = config('mail.from_fallback.address', config('mail.from.address'));
            $brevoSenderName = config('mail.from_fallback.name', config('mail.from.name'));
        }

        config([
            'mail.default' => $brevoEnabled ? 'brevo' : config('mail.default_fallback', config('mail.default')),
            'mail.from.address' => $brevoSenderEmail,
            'mail.from.name' => $brevoSenderName,
        ]);

        Gate::policy(Workspace::class, WorkspacePolicy::class);
        Gate::policy(WorkspaceMembership::class, WorkspaceMembershipPolicy::class);
        Gate::policy(Card::class, CardPolicy::class);
        Gate::policy(SavedSong::class, SavedSongPolicy::class);

        ResetPassword::createUrlUsing(function ($notifiable, string $token): string {
            $route = $notifiable->isAdmin()
                ? 'admin.password.reset'
                : 'user.password.reset';

            return route($route, [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
        });
    }
}
