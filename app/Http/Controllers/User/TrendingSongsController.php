<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\ITunesService;
use App\Services\LastFmService;
use Inertia\Inertia;
use Inertia\Response;

class TrendingSongsController extends Controller
{
    public function index(): Response
    {
        $lastfm = new LastFmService();
        $itunes = new ITunesService();

        // 1. Global Top 50 (Last.fm)
        $globalTop = \Illuminate\Support\Facades\Cache::remember('trending_global_top', 3600, function () use ($lastfm) {
            return $lastfm->getTrendingTracks(20);
        });

        // 2. Pop Hits (iTunes Genre 14)
        $popHits = \Illuminate\Support\Facades\Cache::remember('trending_pop_hits', 3600, function () use ($itunes) {
            return $itunes->getTrendingByGenre(14, 20);
        });

        // 3. Hip-Hop / Rap (iTunes Genre 18)
        $hiphopHits = \Illuminate\Support\Facades\Cache::remember('trending_hiphop_hits', 3600, function () use ($itunes) {
            return $itunes->getTrendingByGenre(18, 20);
        });

        return Inertia::render('User/TrendingSongs', [
            'categories' => [
                [
                    'id' => 'global-top',
                    'title' => 'Global Top Trending',
                    'tracks' => $globalTop,
                ],
                [
                    'id' => 'pop-hits',
                    'title' => 'Pop Hits',
                    'tracks' => $popHits,
                ],
                [
                    'id' => 'hiphop-hits',
                    'title' => 'Hip-Hop & Rap',
                    'tracks' => $hiphopHits,
                ],
            ]
        ]);
    }
}
