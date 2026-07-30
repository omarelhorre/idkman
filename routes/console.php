<?php

use App\Jobs\RecalculateGlobalRanks;
use App\Jobs\RefreshSpotifyTokens;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new RecalculateGlobalRanks)->daily();
Schedule::job(new RefreshSpotifyTokens)->everyFifteenMinutes();
