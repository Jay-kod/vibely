<?php

namespace App\Policies;

use App\Models\SavedSong;
use App\Models\User;

class SavedSongPolicy
{
    public function delete(User $user, SavedSong $savedSong): bool
    {
        return $savedSong->user_id === $user->id;
    }
}
