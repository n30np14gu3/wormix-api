<?php

namespace App\Modules\Pvp;

class PvpLeague
{
    public static function containsBoth(int $firstRating, int $secondRating): bool
    {
        return self::index($firstRating) === self::index($secondRating);
    }

    private static function index(int $rating): int
    {
        $leagues = config('wormix.pvp.rating_leagues', [0, 1000, 3000, 5000, 10000]);
        $index = 0;

        foreach ($leagues as $leagueIndex => $minRating) {
            if ($rating < $minRating) {
                break;
            }
            $index = $leagueIndex;
        }

        return $index;
    }
}
