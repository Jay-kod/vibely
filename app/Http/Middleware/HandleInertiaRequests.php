<?php

namespace App\Http\Middleware;

use App\Notifications\NewUserRegisteredNotification;
use App\Services\EntitlementService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $entitlement = null;
        if ($user && ! $user->isAdmin()) {
            $entitlement = app(EntitlementService::class)->resolve($user);
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => fn () => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'plan' => $entitlement ? $entitlement['plan'] : $user->plan,
                    'profile_photo' => $user->profile_photo,
                    'email_verified' => $user->hasVerifiedEmail(),
                    'email_verified_at' => $user->hasVerifiedEmail() ? true : null,
                ] : null,
                'entitlement' => fn () => $entitlement,
                'notifications' => fn () => $user
                    ? $user->unreadNotifications()
                        ->when(! $user->isAdmin(), fn ($query) => $query->where('type', '!=', NewUserRegisteredNotification::class))
                        ->limit(5)
                        ->get()
                    : [],
                'unread_notifications_count' => fn () => $user
                    ? $user->unreadNotifications()
                        ->when(! $user->isAdmin(), fn ($query) => $query->where('type', '!=', NewUserRegisteredNotification::class))
                        ->count()
                    : 0,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
