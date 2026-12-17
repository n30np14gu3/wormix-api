<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\Arena\EndBattleRequest;
use App\Http\Requests\Internal\PvP\FinishRequest;
use App\Http\Requests\Internal\PvP\LoginRequest;
use App\Http\Requests\Internal\PvP\MatchRequest;
use App\Http\Resources\Internal\PvP\MatchPlayer;
use App\Modules\Pvp\PvpBattleService;

class PvpController extends Controller
{
    public function match(MatchRequest $request, PvpBattleService $service)
    {
        $result = $service->match($request);
        if ($result['Matched']) {
            $result['Players'] = array_map(
                fn ($player) => new MatchPlayer($player),
                $result['Players']
            );
        }
        return ['data' => $result];
    }

    public function login(LoginRequest $request, PvpBattleService $service)
    {
        return ['data' => ['Allowed' => $service->login($request)]];
    }

    public function finish(FinishRequest $request, PvpBattleService $service)
    {
        return ['data' => $service->finish($request)];
    }

    public function endBattle(EndBattleRequest $request, PvpBattleService $service)
    {
        return ['data' => $service->processInventory($request)];
    }
}
