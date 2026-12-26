<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminPlanSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_update_premium_plan_presentation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Plans')
                ->where('plan.visible', true)
                ->where('plan.features.0', 'Higher creative limits')
                ->where('plan.price_label', null)
            );

        $this->actingAs($admin)
            ->put(route('admin.plans.update'), [
                'visible' => true,
                'price_amount' => '12.5',
                'currency' => 'USD',
                'billing_period' => 'monthly',
                'description' => 'Premium access is assigned by the team.',
                'features' => ['More cards', 'Advanced workspaces'],
            ])
            ->assertRedirect();

        $this->assertSame('12.50', SystemSetting::get('premium_price_amount'));
        $this->assertSame('["More cards","Advanced workspaces"]', SystemSetting::get('premium_features'));

        $this->get(route('pricing'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Pricing')
                ->where('premiumPlan.price_label', 'USD 12.50 / month')
                ->where('premiumPlan.features.1', 'Advanced workspaces')
            );

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.upgrade'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Upgrade')
                ->where('premiumPlan.price_label', 'USD 12.50 / month')
                ->where('premiumPlan.description', 'Premium access is assigned by the team.')
            );
    }

    public function test_admin_can_hide_premium_from_plan_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->put(route('admin.plans.update'), [
                'visible' => false,
                'price_amount' => null,
                'currency' => 'USD',
                'billing_period' => 'monthly',
                'description' => 'Premium is currently unavailable.',
                'features' => ['More cards'],
            ])
            ->assertRedirect();

        $this->get(route('pricing'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Pricing')
                ->where('premiumPlan.visible', false)
            );
    }

    public function test_old_default_description_is_replaced_with_current_customer_copy(): void
    {
        SystemSetting::set('premium_description', 'Manually assigned until checkout is configured');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.upgrade'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Upgrade')
                ->where('premiumPlan.description', 'Premium access is managed by our team. Contact us for details.')
            );
    }

    public function test_invalid_premium_plan_settings_are_not_saved(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.plans.index'))
            ->put(route('admin.plans.update'), [
                'visible' => true,
                'price_amount' => '12.999',
                'currency' => 'US',
                'billing_period' => 'monthly',
                'description' => 'Premium plan',
                'features' => ['More cards'],
            ])
            ->assertSessionHasErrors(['price_amount', 'currency']);

        $this->assertNull(SystemSetting::where('key', 'premium_price_amount')->value('value'));
    }

    public function test_guests_cannot_open_premium_plan_settings(): void
    {
        $this->get(route('admin.plans.index'))
            ->assertRedirect(route('admin.login'));
    }
}
