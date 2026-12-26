<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\SearchLog;
use App\Models\User;
use App\Models\AiActivityLog;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function index(): Response
    {
        // Searches per day (last 30 days)
        $searchesPerDay = SearchLog::select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Cards exported per day (last 30 days)
        $cardsPerDay = Card::select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Top 10 searched songs
        $topSongs = SearchLog::select('selected_song', 'selected_artist', DB::raw('COUNT(*) as count'))
            ->whereNotNull('selected_song')
            ->groupBy('selected_song', 'selected_artist')
            ->orderByDesc('count')
            ->take(10)
            ->get();

        // Platform usage breakdown
        $platformUsage = Card::select('platform', DB::raw('COUNT(*) as count'))
            ->groupBy('platform')
            ->orderByDesc('count')
            ->get();

        // User signups per day (last 30 days)
        $signupsPerDay = User::where('role', 'user')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $aiPerDay = AiActivityLog::select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $aiByProvider = AiActivityLog::select('provider', DB::raw('COUNT(*) as count'))
            ->groupBy('provider')
            ->orderByDesc('count')
            ->get();

        $aiByFeature = AiActivityLog::select('feature', DB::raw('COUNT(*) as count'))
            ->groupBy('feature')
            ->orderByDesc('count')
            ->take(10)
            ->get();

        $recentAiActivity = AiActivityLog::query()
            ->with(['user:id,name,email'])
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (AiActivityLog $activity) => [
                'id' => $activity->id,
                'provider' => $activity->provider,
                'model' => $activity->model,
                'feature' => $activity->feature,
                'status' => $activity->status,
                'user' => $activity->user?->name,
                'created_at' => $activity->created_at,
            ]);

        return Inertia::render('Admin/Analytics', [
            'searchesPerDay' => $searchesPerDay,
            'cardsPerDay' => $cardsPerDay,
            'topSongs' => $topSongs,
            'platformUsage' => $platformUsage,
            'signupsPerDay' => $signupsPerDay,
            'totals' => [
                'totalSearches' => SearchLog::count(),
                'totalCards' => Card::count(),
                'totalUsers' => User::where('role', 'user')->count(),
                'totalAiRequests' => AiActivityLog::count(),
                'aiFallbacks' => AiActivityLog::where('status', 'fallback')->count(),
                'aiFailures' => AiActivityLog::where('status', 'failed')->count(),
            ],
            'aiPerDay' => $aiPerDay,
            'aiByProvider' => $aiByProvider,
            'aiByFeature' => $aiByFeature,
            'recentAiActivity' => $recentAiActivity,
        ]);
    }
}
