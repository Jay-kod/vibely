<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\SystemSetting;
use App\Services\OpenAIService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class CardController extends Controller
{
    public function index(): Response
    {
        $cards = Card::where('user_id', Auth::id())
            ->latest()
            ->paginate(12);

        return Inertia::render('User/CardHistory', [
            'cards' => $cards,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('User/CardEditor');
    }

    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();

        // Check daily limit for free users
        $dailyLimit = (int) SystemSetting::get('free_daily_card_limit', 10);

        if ($user->plan === 'free') {
            // Reset counter if it is a new day
            if (!$user->daily_card_reset_date || !$user->daily_card_reset_date->isToday()) {
                $user->update([
                    'daily_card_count' => 0,
                    'daily_card_reset_date' => now()->toDateString(),
                ]);
            }

            if ($user->daily_card_count >= $dailyLimit) {
                return response()->json([
                    'error' => "You've reached your daily limit of {$dailyLimit} cards. Upgrade to Premium for unlimited cards!"
                ], 429);
            }
        }

        $validated = $request->validate([
            'song_title' => 'required|string|max:255',
            'artist' => 'required|string|max:255',
            'album' => 'nullable|string|max:255',
            'album_art_url' => 'nullable|string|max:1000000',
            'release_year' => 'nullable|integer',
            'genre' => 'nullable|string|max:100',
            'duration' => 'nullable|string|max:20',
            'record_label' => 'nullable|string|max:255',
            'bpm' => 'nullable|string|max:10',
            'bpm_estimated' => 'boolean',
            'musical_key' => 'nullable|string|max:20',
            'key_estimated' => 'boolean',
            'stream_count' => 'nullable|integer',
            'listener_count' => 'nullable|integer',
            'chart_position' => 'nullable|string|max:50',
            'platform' => 'required|in:tiktok,instagram,youtube,twitter,whatsapp',
            'theme' => 'required|string|max:50',
            'caption' => 'nullable|string|max:1000',
            'caption_is_ai' => 'boolean',
            'stats_visible' => 'boolean',
            'accent_color' => 'nullable|string|max:7',
        ]);

        $card = Card::create([
            'user_id' => $user->id,
            ...$validated,
        ]);

        // Increment daily counter
        $user->increment('daily_card_count');

        return response()->json([
            'card' => $card,
            'message' => 'Card saved successfully!',
        ], 201);
    }

    public function show(Card $card): Response
    {
        $this->authorize('view', $card);

        return Inertia::render('User/CardEditor', [
            'card' => $card,
        ]);
    }

    public function destroy(Card $card): RedirectResponse
    {
        $this->authorize('delete', $card);

        $card->delete();

        return redirect()->back()->with('success', 'Card deleted.');
    }

    /**
     * Generate an AI caption using Claude API
     */
    public function generateCaption(Request $request): JsonResponse
    {
        $songTitle = $request->get('song_title', '');
        $artist = $request->get('artist', '');
        $platform = $request->get('platform', 'tiktok');
        $genre = $request->get('genre', 'music');
        $releaseYear = $request->get('release_year', 'recent');

        $openai = new OpenAIService();
        $caption = $openai->generateCaption($songTitle, $artist, $platform, [
            'genre' => $genre,
            'release_year' => $releaseYear,
        ]);

        if (!$caption) {
            $fallbacks = [
                "🎵 {$songTitle} by {$artist} hits different. What's your take? 🔥",
                "Obsessed with this track right now! {$songTitle} ✨",
                "{$artist} really outdid themselves with {$songTitle}. 🎧",
                "Can't stop playing {$songTitle} on repeat! 🔁",
                "If you haven't heard {$songTitle} by {$artist} yet, you're missing out. 🌟",
                "Vibing to {$songTitle} all day long. 🎶",
                "This {$genre} track is an absolute masterpiece. 💯",
                "POV: You just discovered your new favorite song. ({$songTitle} by {$artist}) 🎬"
            ];
            $caption = $fallbacks[array_rand($fallbacks)];
        }

        return response()->json([
            'caption' => $caption,
            'is_ai' => true,
        ]);
    }
}
