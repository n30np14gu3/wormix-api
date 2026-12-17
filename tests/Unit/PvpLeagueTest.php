<?php

namespace Tests\Unit;

use App\Modules\Pvp\PvpLeague;
use Tests\TestCase;

class PvpLeagueTest extends TestCase
{
    public function test_players_must_be_in_the_same_client_rating_league(): void
    {
        $this->assertTrue(PvpLeague::containsBoth(0, 999));
        $this->assertFalse(PvpLeague::containsBoth(999, 1000));
        $this->assertTrue(PvpLeague::containsBoth(1000, 2999));
        $this->assertFalse(PvpLeague::containsBoth(2999, 3000));
        $this->assertTrue(PvpLeague::containsBoth(3000, 4999));
        $this->assertFalse(PvpLeague::containsBoth(4999, 5000));
        $this->assertTrue(PvpLeague::containsBoth(5000, 9999));
        $this->assertFalse(PvpLeague::containsBoth(9999, 10000));
        $this->assertTrue(PvpLeague::containsBoth(10000, 50000));
    }

    public function test_league_thresholds_are_configurable(): void
    {
        config()->set('wormix.pvp.rating_leagues', [0, 100]);

        $this->assertTrue(PvpLeague::containsBoth(50, 99));
        $this->assertFalse(PvpLeague::containsBoth(99, 100));
    }
}
