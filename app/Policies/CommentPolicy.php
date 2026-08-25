<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function update(User $user, Comment $comment): bool
    {
        return $user->id === $comment->user_id;
    }

    /**
     * Komentarz może usunąć jego autor albo właściciel filmu (moderacja).
     */
    public function delete(User $user, Comment $comment): bool
    {
        return (bool) $user->is_admin
            || $user->id === $comment->user_id
            || $user->id === $comment->video?->user_id;
    }
}
