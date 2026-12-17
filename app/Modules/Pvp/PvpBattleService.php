<?php

namespace App\Modules\Pvp;

use App\Helpers\Wormix\WormixTrashHelper;
use App\Http\Requests\Internal\Arena\EndBattleRequest;
use App\Http\Requests\Internal\PvP\FinishRequest;
use App\Http\Requests\Internal\PvP\LoginRequest;
use App\Http\Requests\Internal\PvP\MatchRequest;
use App\Models\Wormix\PvpBattle;
use App\Models\Wormix\PvpBattlePlayer;
use App\Models\Wormix\Reagent;
use App\Models\Wormix\UserProfile;
use App\Models\Wormix\UserTeam;
use App\Models\Wormix\UserWeapon;
use App\Models\Wormix\WormData;
use App\Modules\UserSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PvpBattleService
{
    public function match(MatchRequest $request): array
    {
        $wager = (int) $request->json('Wager');
        $rules = config("wormix.pvp.wagers.{$wager}");
        if ($rules === null) {
            return ['Matched' => false, 'ErrorCode' => 1];
        }

        $requesterId = (int) $request->json('internal_user_id');
        $candidateIds = array_values(array_filter(
            $request->json('CandidateIds', []),
            fn ($id) => (int) $id !== $requesterId
        ));

        $result = DB::transaction(function () use ($request, $requesterId, $candidateIds, $wager, $rules) {
            $userIds = array_values(array_unique(array_merge([$requesterId], $candidateIds)));
            $profiles = UserProfile::query()
                ->whereIn('user_id', $userIds)
                ->orderBy('user_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('user_id');

            $requesterProfile = $profiles->get($requesterId);
            if ($requesterProfile === null) {
                return ['Matched' => false, 'ErrorCode' => 1];
            }

            $activeUserIds = PvpBattlePlayer::query()
                ->whereIn('user_id', $userIds)
                ->whereHas('battle', fn ($query) => $query->where('status', PvpBattle::STATUS_ACTIVE))
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $states = [];
            foreach ($userIds as $userId) {
                $states[$userId] = $this->playerState($userId);
            }

            $requesterError = $this->playerError(
                $requesterId,
                $requesterProfile,
                $states[$requesterId],
                $wager,
                $rules,
                $activeUserIds
            );
            if ($requesterError !== 0) {
                return ['Matched' => false, 'ErrorCode' => $requesterError];
            }

            $opponentId = null;
            foreach ($candidateIds as $candidateId) {
                $candidateProfile = $profiles->get($candidateId);
                if ($candidateProfile === null || ! PvpLeague::containsBoth((int) $requesterProfile->rating, (int) $candidateProfile->rating)) {
                    continue;
                }
                if ($this->playerError($candidateId, $candidateProfile, $states[$candidateId], $wager, $rules, $activeUserIds) === 0) {
                    $opponentId = (int) $candidateId;
                    break;
                }
            }

            if ($opponentId === null) {
                return ['Matched' => false, 'ErrorCode' => 0];
            }

            $opponentProfile = $profiles->get($opponentId);
            $reagents = Reagent::query()
                ->pluck('reagent_id')
                ->shuffle()
                ->take(random_int(0, 3))
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            $battle = PvpBattle::query()->create([
                'wager' => $wager,
                'map_id' => (int) $request->json('MapId'),
                'seed' => (int) $request->json('Seed'),
                'first_player_id' => $request->boolean('FirstPlayerIsRequester') ? $requesterId : $opponentId,
                'reagents' => $reagents,
                'status' => PvpBattle::STATUS_ACTIVE,
            ]);

            foreach ([$requesterProfile, $opponentProfile] as $profile) {
                $userId = (int) $profile->user_id;
                $state = $states[$userId];
                PvpBattlePlayer::query()->create([
                    'battle_id' => $battle->id,
                    'user_id' => $userId,
                    'level' => $state['level'],
                    'team_level' => $state['team_level'],
                    'rating_before' => $profile->rating,
                ]);
                $profile->money -= $wager;
                $profile->save();
            }

            return [
                'Matched' => true,
                'ErrorCode' => 0,
                'Battle' => $battle,
                'Profiles' => [$requesterProfile, $opponentProfile],
            ];
        });

        if (! $result['Matched']) {
            return $result;
        }

        $battle = $result['Battle'];
        return [
            'Matched' => true,
            'ErrorCode' => 0,
            'BattleId' => $battle->id,
            'Seed' => $battle->seed,
            'FirstPlayerId' => $battle->first_player_id,
            'ReagentsForBattle' => $battle->reagents,
            'Players' => array_map(fn ($profile) => [
                'ProfileId' => $profile->user_id,
                'Profile' => $profile,
            ], $result['Profiles']),
        ];
    }

    public function login(LoginRequest $request): bool
    {
        $userId = (int) $request->json('internal_user_id');
        $participates = PvpBattle::query()
            ->where('id', $request->json('BattleId'))
            ->where('status', PvpBattle::STATUS_ACTIVE)
            ->whereHas('players', fn ($query) => $query->where('user_id', $userId))
            ->exists();
        if (! $participates) {
            return false;
        }

        try {
            $session = new UserSession($userId);
            $authKey = $session->getAuthKey();
        } catch (\Throwable) {
            return false;
        }

        return $authKey !== '' && hash_equals($authKey, (string) $request->json('AuthKey'));
    }

    public function finish(FinishRequest $request): array
    {
        $userId = (int) $request->json('internal_user_id');
        $winnerId = $request->json('WinnerId');
        $winnerId = $winnerId === null ? null : (int) $winnerId;

        return DB::transaction(function () use ($request, $userId, $winnerId) {
            $battle = PvpBattle::query()
                ->where('id', $request->json('BattleId'))
                ->lockForUpdate()
                ->first();
            if ($battle === null) {
                throw ValidationException::withMessages(['BattleId' => ['Unknown PvP battle.']]);
            }

            $players = $battle->players()->orderBy('user_id')->lockForUpdate()->get();
            if ($players->firstWhere('user_id', $userId) === null) {
                throw ValidationException::withMessages(['BattleId' => ['Player does not belong to this battle.']]);
            }

            if ($battle->status === PvpBattle::STATUS_FINISHED) {
                return $this->finishResult($battle, $players);
            }

            if ($winnerId !== null && $players->firstWhere('user_id', $winnerId) === null) {
                throw ValidationException::withMessages(['WinnerId' => ['Winner does not belong to this battle.']]);
            }

            $profiles = UserProfile::query()
                ->whereIn('user_id', $players->pluck('user_id'))
                ->orderBy('user_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('user_id');
            $award = (int) config("wormix.pvp.wagers.{$battle->wager}.award");

            foreach ($players as $player) {
                $outcome = $winnerId === null ? 0 : ((int) $player->user_id === $winnerId ? 1 : -1);
                $ratingDelta = PvpRatingCalculator::calculate(
                    $outcome,
                    (int) $battle->wager,
                    (int) $player->level,
                    (int) $player->team_level,
                    (int) $player->rating_before
                );
                $profile = $profiles->get($player->user_id);
                if ($profile === null) {
                    throw ValidationException::withMessages(['BattleId' => ['Player profile is missing.']]);
                }

                if ($outcome > 0) {
                    $profile->money += $battle->wager + $award;
                    $moneyDelta = $award;
                } elseif ($outcome === 0) {
                    $profile->money += $battle->wager;
                    $moneyDelta = 0;
                } else {
                    $moneyDelta = -$battle->wager;
                }

                $profile->rating = max(0, $profile->rating + $ratingDelta);
                $profile->save();

                $player->outcome = $outcome;
                $player->rating_delta = $ratingDelta;
                $player->rating_after = $profile->rating;
                $player->money_delta = $moneyDelta;
                $player->save();
            }

            $battle->status = PvpBattle::STATUS_FINISHED;
            $battle->winner_id = $winnerId;
            $battle->end_reason = $request->json('Reason');
            $battle->finished_at = now();
            $battle->save();

            return $this->finishResult($battle, $players);
        });
    }

    public function processInventory(EndBattleRequest $request): array
    {
        $userId = (int) $request->json('internal_user_id');

        return DB::transaction(function () use ($request, $userId) {
            $battle = PvpBattle::query()
                ->where('id', $request->json('BattleId'))
                ->lockForUpdate()
                ->first();
            if ($battle === null || $battle->status !== PvpBattle::STATUS_FINISHED) {
                throw ValidationException::withMessages(['BattleId' => ['PvP battle is not finished.']]);
            }

            $player = $battle->players()->where('user_id', $userId)->lockForUpdate()->first();
            if ($player === null) {
                throw ValidationException::withMessages(['BattleId' => ['Player does not belong to this battle.']]);
            }
            if ($player->inventory_processed) {
                return ['Status' => 'OK', 'AlreadyProcessed' => true];
            }

            foreach ($request->json('Items', []) as $item) {
                if (($item['Count'] ?? 0) <= 0) {
                    continue;
                }
                $weapon = UserWeapon::query()
                    ->where('owner_id', $userId)
                    ->where('weapon_id', $item['Id'] ?? 0)
                    ->where('count', '!=', -1)
                    ->lockForUpdate()
                    ->first();
                if ($weapon === null) {
                    continue;
                }
                $weapon->count = max(0, $weapon->count - $item['Count']);
                $weapon->save();
            }

            $reagents = $request->json('CollectedReagents', []);
            $allowedReagents = array_map('intval', $battle->reagents);
            $valid = true;
            foreach ($reagents as $reagent) {
                if (! in_array((int) $reagent, $allowedReagents, true)) {
                    $valid = false;
                    break;
                }
            }
            if ($valid) {
                $profile = UserProfile::query()->where('user_id', $userId)->lockForUpdate()->first();
                if ($profile !== null) {
                    WormixTrashHelper::addReagents($profile, $reagents);
                }
            }

            $player->inventory_processed = true;
            $player->save();

            return ['Status' => 'OK', 'AlreadyProcessed' => false];
        });
    }

    private function playerState(int $userId): ?array
    {
        $worm = WormData::query()->where('owner_id', $userId)->first();
        if ($worm === null) {
            return null;
        }

        $team = UserTeam::query()->with('teammate')->where('user_id', $userId)->get();
        return [
            'level' => (int) $worm->level,
            'team_level' => (int) $team->sum(fn ($member) => $member->teammate->level),
            'team_count' => $team->count(),
        ];
    }

    private function playerError(int $userId, ?UserProfile $profile, ?array $state, int $wager, array $rules, array $activeUserIds): int
    {
        if ($profile === null || $state === null || in_array($userId, $activeUserIds, true)) {
            return 1;
        }
        if ($profile->money < $wager) {
            return 3;
        }
        if ($state['level'] < $rules['min_level']) {
            return 1;
        }
        if (($rules['requires_team'] ?? false) && $state['team_count'] < 2) {
            return 1;
        }
        return 0;
    }

    private function finishResult(PvpBattle $battle, $players): array
    {
        return [
            'BattleId' => $battle->id,
            'WinnerId' => $battle->winner_id,
            'Players' => $players->map(fn ($player) => [
                'ProfileId' => $player->user_id,
                'Outcome' => $player->outcome,
                'RatingDelta' => $player->rating_delta,
                'RatingAfter' => $player->rating_after,
                'MoneyDelta' => $player->money_delta,
            ])->values()->all(),
        ];
    }
}
