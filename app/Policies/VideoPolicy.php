<?php

namespace App\Policies;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Models\User;
use App\Models\Video;
use App\Support\IpAccess;
use Illuminate\Http\Request;

/**
 * Reguły dostępu do filmów.
 *
 * Kluczowa metoda to view(): decyduje zarówno o stronie filmu, o embedzie,
 * jak i o każdym segmencie HLS. Gość jest reprezentowany przez $user === null.
 */
class VideoPolicy
{
    public function __construct(
        private readonly IpAccess $ipAccess,
        private readonly Request $request,
    ) {}

    /**
     * Podgląd filmu zgodnie ze statusem widoczności oraz blokadą.
     */
    public function view(?User $user, Video $video): bool
    {
        // Administrator widzi wszystkie filmy
        if ($user !== null && $user->is_admin) {
            return true;
        }

        // Jeśli film jest zablokowany, tylko admin i ewentualnie autor (z informacją o blokadzie)
        if ($video->is_blocked) {
            return $user !== null && $user->id === $video->user_id;
        }

        // Autor i tak widzi swój materiał, nawet w trakcie przetwarzania.
        if ($user !== null && $user->id === $video->user_id) {
            return true;
        }

        // Dla pozostałych film musi być gotowy do odtwarzania.
        if ($video->processing_status !== VideoProcessingStatus::COMPLETED) {
            return false;
        }

        return match ($video->visibility) {
            VideoVisibility::PUBLIC => true,
            VideoVisibility::INTERNAL => $this->ipAccess->allows($this->request->ip()),
            VideoVisibility::PRIVATE => $user !== null,
        };
    }

    /**
     * Osadzanie w iframe – prywatnych i zablokowanych filmów nie wypuszczamy poza serwis.
     */
    public function embed(?User $user, Video $video): bool
    {
        if ($video->is_blocked) {
            return false;
        }

        if ($video->processing_status !== VideoProcessingStatus::COMPLETED) {
            return false;
        }

        return match ($video->visibility) {
            VideoVisibility::PUBLIC => true,
            VideoVisibility::INTERNAL => $this->ipAccess->allows($this->request->ip()),
            VideoVisibility::PRIVATE => $user !== null && $user->id === $video->user_id,
        };
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Video $video): bool
    {
        return $user->is_admin || $user->id === $video->user_id;
    }

    public function delete(User $user, Video $video): bool
    {
        return $user->is_admin || $user->id === $video->user_id;
    }

    public function block(User $user, Video $video): bool
    {
        return (bool) $user->is_admin;
    }

    /**
     * Komentowanie i głosowanie wymaga zalogowania oraz prawa do oglądania (oraz braku blokady).
     */
    public function interact(?User $user, Video $video): bool
    {
        if ($video->is_blocked) {
            return false;
        }

        return $user !== null && $this->view($user, $video);
    }

    /**
     * Komentowanie – dodatkowo gaszone globalnym przełącznikiem FEATURE_COMMENTS.
     */
    public function comment(?User $user, Video $video): bool
    {
        return config('features.comments') && $this->interact($user, $video);
    }

    /**
     * Głosowanie łapką – dodatkowo gaszone globalnym przełącznikiem FEATURE_VOTES.
     */
    public function vote(?User $user, Video $video): bool
    {
        return config('features.votes') && $this->interact($user, $video);
    }
}
