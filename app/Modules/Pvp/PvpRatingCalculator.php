<?php

namespace App\Modules\Pvp;

class PvpRatingCalculator
{
    public static function calculate(int $outcome, int $wager, int $level, int $teamLevel, int $rating): int
    {
        if ($outcome === 0) {
            return 0;
        }

        $levelBasket = max(1, intdiv($level, 3));

        if ($outcome < 0) {
            $delta = -min(
                $rating,
                (int) ceil($levelBasket * $levelBasket / 4) + self::floorDivide($teamLevel - $level, 6)
            );

            if ($rating > 20000) {
                $delta -= intdiv($rating - 20000, 200);
            }

            return $delta;
        }

        $delta = 1 + (int) ceil($levelBasket * $levelBasket / 3) + self::floorDivide($teamLevel - $level, 3);
        $multiplier = config("wormix.pvp.wagers.{$wager}.rating_multiplier", 1.0);

        return (int) round($delta * $multiplier);
    }

    private static function floorDivide(int $value, int $divisor): int
    {
        $result = intdiv($value, $divisor);
        if ($value < 0 && $value % $divisor !== 0) {
            $result--;
        }
        return $result;
    }
}
