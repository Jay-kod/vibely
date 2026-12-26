<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class DemoAccountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_demo_seeder_creates_admin_and_user_accounts(): void
    {
        $this->app['env'] = 'local';
        config()->set('demo.enabled', true);

        $this->seed(DemoAccountsSeeder::class);

        $admin = User::where('email', 'demo.admin@vibely.test')->firstOrFail();
        $this->assertSame('super_admin', $admin->role);
        $this->assertTrue(Hash::check('VibelyDemoAdmin!2026', $admin->password));
        $this->assertNotNull($admin->email_verified_at);

        $user = User::where('email', 'demo.user@vibely.test')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertTrue(Hash::check('VibelyDemoUser!2026', $user->password));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_demo_seeder_refuses_to_run_outside_local_environment(): void
    {
        $this->app['env'] = 'production';
        config()->set('demo.enabled', true);

        $this->expectException(LogicException::class);

        $this->seed(DemoAccountsSeeder::class);
    }

    public function test_demo_admin_can_log_in_through_admin_login(): void
    {
        $this->seedLocalDemoAccounts();

        $this->post(route('admin.login'), [
            'email' => 'demo.admin@vibely.test',
            'password' => 'VibelyDemoAdmin!2026',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_demo_user_can_log_in_through_user_login(): void
    {
        $this->seedLocalDemoAccounts();

        $this->post(route('user.login'), [
            'email' => 'demo.user@vibely.test',
            'password' => 'VibelyDemoUser!2026',
        ])->assertRedirect(route('user.dashboard'));

        $this->get(route('user.dashboard'))->assertOk();
    }

    private function seedLocalDemoAccounts(): void
    {
        $this->app['env'] = 'local';
        config()->set('demo.enabled', true);

        $this->seed(DemoAccountsSeeder::class);

        $this->app['env'] = 'testing';
        config()->set('demo.enabled', false);
    }
}
