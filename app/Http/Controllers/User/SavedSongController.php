<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\SavedSong;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SavedSongController extends Controller
{
    public function index(): Response
    {
        $savedSongs = SavedSong::where('user_id', Auth::id())
            ->latest()
            ->paginate(20);

        return Inertia::render('User/SavedSongs', [
            'savedSongs' => $savedSongs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'song_title' => 'required|string|max:255',
            'artist' => 'required|string|max:255',
            'album' => 'nullable|string|max:255',
            'album_art_url' => 'nullable|url|max:500',
            'spotify_id' => 'nullable|string|max:100',
            'lastfm_url' => 'nullable|url|max:500',
        ]);

        SavedSong::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'song_title' => $validated['song_title'],
                'artist' => $validated['artist'],
            ],
            $validated
        );

        return redirect()->back()->with('success', 'Song saved!');
    }

    public function destroy(SavedSong $savedSong): RedirectResponse
    {
        if ($savedSong->user_id !== Auth::id()) {
            abort(403);
        }

        $savedSong->delete();

        return redirect()->back()->with('success', 'Song removed from saved list.');
    }
}
