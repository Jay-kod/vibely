<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StripeClient;
use App\Support\PremiumPlanConfiguration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlanSettingsController extends Controller
{
    public function index(StripeClient $stripe): Response
    {
        return Inertia::render('Admin/Plans', [
            'plan' => PremiumPlanConfiguration::current(),
            'stripeReadiness' => $stripe->readiness(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'visible' => ['required', 'boolean'],
            'price_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'billing_period' => ['required', 'in:monthly,yearly,one_time'],
            'description' => ['required', 'string', 'max:200'],
            'features' => ['required', 'array', 'min:1', 'max:8'],
            'features.*' => ['required', 'string', 'max:120', 'regex:/\S/', 'distinct'],
            'premium_daily_card_limit' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            'grace_period_days' => ['sometimes', 'integer', 'min:0', 'max:30'],
            'rollout_mode' => ['sometimes', 'in:off,beta,everyone'],
            'beta_emails' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'stripe_price_id' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        PremiumPlanConfiguration::update($validated);

        return redirect()->back()->with(
            'success',
            'Premium plan settings saved.'
        );
    }
}
