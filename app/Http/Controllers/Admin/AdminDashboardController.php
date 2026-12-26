<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\Card;
use App\Models\SearchLog;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\AiActivityLog;
use App\Services\SystemHealthService;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(SystemHealthService $systemHealth): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'systemHealth' => $systemHealth->snapshot(),
            'stats' => [
                'totalUsers' => User::where('role', 'user')->count(),
                'cardsToday' => Card::whereDate('created_at', today())->count(),
                'totalCards' => Card::count(),
                'searchesToday' => SearchLog::whereDate('created_at', today())->count(),
                'openTickets' => SupportTicket::where('status', 'open')->count(),
                'aiRequestsToday' => AiActivityLog::whereDate('created_at', today())->count(),
                'aiFallbacksToday' => AiActivityLog::whereDate('created_at', today())->where('status', 'fallback')->count(),
            ],
            'apiStatuses' => ApiKey::all(['service', 'status', 'last_tested_at', 'daily_calls']),
            'recentUsers' => User::where('role', 'user')->latest()->take(5)->get(['id', 'name', 'email', 'created_at']),
        ]);
    }
}
