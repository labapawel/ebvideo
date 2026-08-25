<?php

namespace App\Enums;

enum VoteType: string
{
    case LIKE = 'like';
    case DISLIKE = 'dislike';
}
