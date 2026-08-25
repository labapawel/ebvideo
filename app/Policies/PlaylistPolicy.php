<?php

namespace App\Policies;

use App\Enums\PlaylistVisibility;
use App\Models\Playlist;
use App\Models\User;

class PlaylistPolicy
{
    /**
     * Podgląd playlisty.
     */
    public function view(?User $user, Playlist $playlist): bool
    {
        if ($user !== null && $user->is_admin) {
            return true;
        }

        if ($user !== null && $user->id === $playlist->user_id) {
            return true;
        }

        return match ($playlist->visibility) {
            PlaylistVisibility::PUBLIC, PlaylistVisibility::UNLISTED => true,
            PlaylistVisibility::PRIVATE => false,
        };
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Playlist $playlist): bool
    {
        return $user->is_admin || $user->id === $playlist->user_id;
    }

    public function delete(User $user, Playlist $playlist): bool
    {
        return $user->is_admin || $user->id === $playlist->user_id;
    }
}
