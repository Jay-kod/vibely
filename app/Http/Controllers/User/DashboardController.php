<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        
        $recentCards = Card::where('user_id', $user->id)
            ->latest()
            ->take(6)
            ->get();

        $totalCards = Card::where('user_id', $user->id)->count();
        
        $dailyLimit = (int) SystemSetting::get('free_daily_card_limit', 10);
        
        $cardsRemaining = $user->plan === 'free' ? max(0, $dailyLimit - $user->daily_card_count) : 'Unlimited';

        return Inertia::render('Dashboard', [
            'recentCards' => $recentCards,
            'stats' => [
                'total_cards' => $totalCards,
                'cards_remaining_today' => $cardsRemaining,
                'plan' => ucfirst($user->plan),
            ]
        ]);
    }
}
