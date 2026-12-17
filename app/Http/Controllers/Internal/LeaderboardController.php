<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\Info\GetDailyRatingRequest;
use App\Http\Resources\Internal\Info\RatingProfileStructure;
use App\Modules\Pvp\LeaderboardService;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function getRating(Request $request, LeaderboardService $service)
    {
        $profiles = $service->allTime((int) $request->json('internal_user_id'));
        return ['data' => ['UserProfileStructures' => RatingProfileStructure::collection($profiles)]];
    }

    public function getDailyRating(GetDailyRatingRequest $request, LeaderboardService $service)
    {
        $profiles = $service->daily(
            (int) $request->json('internal_user_id'),
            $request->boolean('Yesterday')
        );
        return ['data' => ['UserProfileStructures' => RatingProfileStructure::collection($profiles)]];
    }
}
