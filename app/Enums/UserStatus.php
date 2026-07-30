<?php

namespace App\Enums;

enum UserStatus: string
{
    case LOCKED_IN = 'LOCKED_IN';
    case AWAY_FROM_THE_BOOKS = 'AWAY_FROM_THE_BOOKS';
}
