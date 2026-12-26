<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\ITunesService;
use App\Services\LastFmService;
use App\Services\DeezerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TrendingSongsController extends Controller
{
    private const COUNTRIES = [
        'ae' => 'United Arab Emirates',
        'ar' => 'Argentina',
        'au' => 'Australia',
        'br' => 'Brazil',
        'ca' => 'Canada',
        'ch' => 'Switzerland',
        'cl' => 'Chile',
        'cn' => 'China',
        'de' => 'Germany',
        'dk' => 'Denmark',
        'es' => 'Spain',
        'fi' => 'Finland',
        'fr' => 'France',
        'gb' => 'United Kingdom',
        'gh' => 'Ghana',
        'hk' => 'Hong Kong',
        'id' => 'Indonesia',
        'ie' => 'Ireland',
        'in' => 'India',
        'it' => 'Italy',
        'jp' => 'Japan',
        'ke' => 'Kenya',
        'kr' => 'South Korea',
        'mx' => 'Mexico',
        'my' => 'Malaysia',
        'ng' => 'Nigeria',
        'nl' => 'Netherlands',
        'no' => 'Norway',
        'nz' => 'New Zealand',
        'ph' => 'Philippines',
        'pl' => 'Poland',
        'pt' => 'Portugal',
        'ru' => 'Russia',
        'sa' => 'Saudi Arabia',
        'se' => 'Sweden',
        'sg' => 'Singapore',
        'th' => 'Thailand',
        'tr' => 'Turkey',
        'tw' => 'Taiwan',
        'us' => 'United States',
        'za' => 'South Africa',
    ];

    public function index(Request $request, ITunesService $itunes, LastFmService $lastfm, DeezerService $deezer): Response
    {
        $validated = $request->validate([
            'scope' => ['nullable', Rule::in(['global', 'country'])],
            'country' => ['nullable', Rule::in(array_keys(self::COUNTRIES))],
        ]);
        $scope = $validated['scope'] ?? 'global';
        $country = $scope === 'country' ? ($validated['country'] ?? 'us') : null;

        if ($scope === 'global') {
            $chart = Cache::remember(
                'trending_chart_global',
                now()->addMinutes(15),
                fn (): array => $this->globalChart($lastfm, $deezer)
            );
        } else {
            $chart = Cache::remember(
                'trending_chart_country_' . $country,
                now()->addMinutes(30),
                fn (): array => $itunes->getCountryTopSongs($country, 25)
            );
        }

        return Inertia::render('User/TrendingSongs', [
            'scope' => $scope,
            'selectedCountry' => $country,
            'countries' => collect(self::COUNTRIES)
                ->map(fn (string $name, string $code): array => ['code' => $code, 'name' => $name])
                ->values()
                ->all(),
            'chart' => $chart,
        ]);
    }

    private function globalChart(LastFmService $lastfm, DeezerService $deezer): array
    {
        $lastFmChart = $lastfm->getGlobalTrendingChart(25);
        if ($lastFmChart['available']) {
            return $lastFmChart;
        }

        return $deezer->getGlobalTrendingChart(25);
    }
}
