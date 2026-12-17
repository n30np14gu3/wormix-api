<?php

namespace App\Modules\Pvp;

use App\Models\Wormix\PvpBattle;
use App\Models\Wormix\PvpBattlePlayer;
use App\Models\Wormix\UserProfile;
use Illuminate\Support\Carbon;

class LeaderboardService
{
    private const LIMIT = 30;

    public function allTime(int $userId): array
    {
        return $this->build($userId, null);
    }

    public function daily(int $userId, bool $yesterday): array
    {
        $date = now()->startOfDay();
        if ($yesterday) {
            $date->subDay();
        }
        return $this->build($userId, $date);
    }

    private function build(int $userId, ?Carbon $date): array
    {
        $dailyRatings = [];
        if ($date !== null) {
            $dailyRatings = PvpBattlePlayer::query()
                ->join('wormix_pvp_battles', 'wormix_pvp_battles.id', '=', 'wormix_pvp_battle_players.battle_id')
                ->where('wormix_pvp_battles.status', PvpBattle::STATUS_FINISHED)
                ->whereDate('wormix_pvp_battles.finished_at', $date->toDateString())
                ->groupBy('wormix_pvp_battle_players.user_id')
                ->selectRaw('wormix_pvp_battle_players.user_id, SUM(wormix_pvp_battle_players.rating_delta) AS rating')
                ->pluck('rating', 'wormix_pvp_battle_players.user_id')
                ->map(fn ($rating) => max(0, (int) $rating))
                ->all();
        }

        $profiles = UserProfile::query()
            ->with(['user.worm_data', 'teammates'])
            ->get();

        $result = [];
        foreach ($profiles as $profile) {
            $dailyRating = $dailyRatings[$profile->user_id] ?? 0;
            if ($date !== null && ! array_key_exists($profile->user_id, $dailyRatings) && $profile->user_id !== $userId) {
                continue;
            }
            $worm = $profile->user->worm_data;
            if ($worm === null) {
                continue;
            }
            $result[] = [
                'profile' => $profile,
                'worm' => $worm,
                'group_count' => $profile->teammates->count(),
                'daily_rating' => $dailyRating,
            ];
        }

        usort($result, function ($first, $second) use ($date) {
            $firstRating = $date === null ? $first['profile']->rating : $first['daily_rating'];
            $secondRating = $date === null ? $second['profile']->rating : $second['daily_rating'];
            if ($firstRating !== $secondRating) {
                return $secondRating <=> $firstRating;
            }
            if ($date !== null && $first['profile']->rating !== $second['profile']->rating) {
                return $second['profile']->rating <=> $first['profile']->rating;
            }
            return $first['profile']->user_id <=> $second['profile']->user_id;
        });

        $top = array_slice($result, 0, self::LIMIT);
        foreach ($result as $index => $entry) {
            if ($entry['profile']->user_id === $userId && $index >= self::LIMIT) {
                $top[] = $entry;
                break;
            }
        }
        return $top;
    }
}
