<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\EntitlementService;
use App\Support\PremiumPlanConfiguration;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function about(): Response
    {
        return Inertia::render('Public/About');
    }

    public function pricing(EntitlementService $entitlements): Response
    {
        $config = PremiumPlanConfiguration::current();

        return Inertia::render('Public/Pricing', [
            'premiumPlan' => $config,
            'checkoutAvailable' => $config['rollout_mode'] === 'everyone'
                && $entitlements->isCheckoutAvailableFor(auth()->user()),
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('Public/Privacy');
    }

    public function terms(): Response
    {
        return Inertia::render('Public/Terms');
    }
}
