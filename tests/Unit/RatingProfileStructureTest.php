<?php

namespace Tests\Unit;

use App\Http\Resources\Internal\Info\RatingProfileStructure;
use App\Models\User;
use App\Models\Wormix\UserProfile;
use App\Models\Wormix\UserTeam;
use App\Models\Wormix\WormData;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Tests\TestCase;

class RatingProfileStructureTest extends TestCase
{
    public function test_rating_profile_contains_the_complete_client_contract(): void
    {
        $worm = new WormData();
        $worm->armor = 12;
        $worm->attack = 14;
        $worm->level = 8;
        $worm->hat = 1002;

        $user = new User();
        $user->id = 7;
        $user->setRelation('worm_data', $worm);

        $profile = new UserProfile();
        $profile->user_id = 7;
        $profile->money = 450;
        $profile->real_money = 3;
        $profile->reaction_rate = 9;
        $profile->rating = 1250;
        $profile->setRelation('user', $user);
        $profile->setRelation('teammates', new Collection([new UserTeam(), new UserTeam()]));

        $result = (new RatingProfileStructure([
            'profile' => $profile,
            'worm' => $worm,
            'group_count' => 2,
            'daily_rating' => 35,
        ]))->toArray(Request::create('/'));

        $this->assertSame([
            'Id' => 7,
            'SocialId' => '7',
            'Armor' => 12,
            'Attack' => 14,
            'Level' => 8,
            'Money' => 450,
            'RealMoney' => 3,
            'ReactionRate' => 9,
            'Rating' => 1250,
            'GroupCount' => 2,
            'Hat' => 1002,
            'DailyRating' => 35,
        ], $result);
    }
}
