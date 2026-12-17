<?php

namespace App\Http\Resources\Internal\Info;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RatingProfileStructure extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this['profile'];
        $worm = $this['worm'];
        return [
            'Id' => $profile->user_id,
            'SocialId' => (string) $profile->user_id,
            'Armor' => $worm->armor,
            'Attack' => $worm->attack,
            'Level' => $worm->level,
            'Money' => $profile->money,
            'RealMoney' => $profile->real_money,
            'ReactionRate' => $profile->reaction_rate,
            'Rating' => $profile->rating,
            'GroupCount' => $this['group_count'],
            'Hat' => $worm->hat,
            'DailyRating' => $this['daily_rating'],
        ];
    }
}
