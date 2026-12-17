<?php

namespace Tests\Unit;

use App\Modules\Pvp\PvpRatingCalculator;
use Tests\TestCase;

class PvpRatingCalculatorTest extends TestCase
{
    public function test_win_matches_client_formula_for_each_wager(): void
    {
        $this->assertSame(35, PvpRatingCalculator::calculate(1, 15, 30, 30, 1000));
        $this->assertSame(39, PvpRatingCalculator::calculate(1, 50, 30, 30, 1000));
        $this->assertSame(44, PvpRatingCalculator::calculate(1, 300, 30, 30, 1000));
    }

    public function test_win_uses_team_levels_and_minimum_level_basket(): void
    {
        $this->assertSame(2, PvpRatingCalculator::calculate(1, 15, 4, 4, 0));
        $this->assertSame(11, PvpRatingCalculator::calculate(1, 15, 12, 24, 100));
    }

    public function test_loss_is_limited_by_rating_except_high_rating_penalty(): void
    {
        $this->assertSame(-1, PvpRatingCalculator::calculate(-1, 15, 4, 4, 100));
        $this->assertSame(-10, PvpRatingCalculator::calculate(-1, 15, 30, 30, 10));
        $this->assertSame(-50, PvpRatingCalculator::calculate(-1, 15, 30, 30, 25000));
    }

    public function test_negative_team_difference_uses_floor_like_actionscript(): void
    {
        $this->assertSame(-2, PvpRatingCalculator::calculate(-1, 15, 10, 8, 100));
        $this->assertSame(3, PvpRatingCalculator::calculate(1, 15, 10, 8, 100));
    }

    public function test_draw_does_not_change_rating(): void
    {
        $this->assertSame(0, PvpRatingCalculator::calculate(0, 300, 30, 60, 25000));
    }
}
