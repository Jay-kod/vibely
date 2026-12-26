<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\NewUserRegisteredNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_users_do_not_see_admin_registration_notifications(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $newUser = User::factory()->create(['role' => 'user']);
        $user->notify(new NewUserRegisteredNotification($newUser));

        $this->actingAs($user)
            ->get(route('user.notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Notifications')
                ->where('notifications.total', 0)
                ->where('auth.notifications', [])
                ->where('auth.unread_notifications_count', 0)
            );
    }
}
