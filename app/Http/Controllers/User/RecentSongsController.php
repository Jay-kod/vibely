<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\SearchLog;
use App\Services\ITunesService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RecentSongsController extends Controller
{
    public function index(): Response
    {
        $itunes = new ITunesService();
        // Fetch 200 to ensure we get enough new songs after filtering out the old ones
        $releases = \Illuminate\Support\Facades\Cache::remember('recent_new_releases', 3600, function () use ($itunes) {
            return $itunes->getNewReleases(200);
        });

        return Inertia::render('User/RecentSongs', [
            'newReleases' => $releases['new'],
            'upcomingSongs' => $releases['upcoming']
        ]);
    }
}
