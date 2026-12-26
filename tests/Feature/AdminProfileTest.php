<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_profile_route_renders_admin_layout_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Profile/Edit')
                ->where('mustVerifyEmail', true)
            );
    }

    public function test_admin_profile_updates_return_to_the_admin_profile_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.profile.update'), [
                'name' => 'Updated Admin',
                'email' => $admin->email,
            ])
            ->assertRedirect(route('admin.profile.edit'));

        $this->assertSame('Updated Admin', $admin->fresh()->name);
    }

    public function test_regular_users_cannot_open_admin_profile(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('admin.profile.edit'))
            ->assertForbidden();
    }

    public function test_admin_can_still_permanently_delete_their_account(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.profile.destroy'), [
                'password' => 'password',
            ])
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($admin->fresh());
    }
}
