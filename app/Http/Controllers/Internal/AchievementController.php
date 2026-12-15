<?php

namespace App\Http\Controllers\Internal;

use App\Helpers\Wormix\WormixTrashHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\Achievements\AchieveLoginRequest;
use App\Http\Requests\Internal\Achievements\ChooseBonusItemRequest;
use App\Http\Requests\Internal\Achievements\GetAchievementsRequest;
use App\Http\Requests\Internal\Achievements\IncreaseAchievementsRequest;
use App\Http\Requests\Internal\Achievements\SyncInvestedAwardPointsRequest;
use App\Http\Resources\Internal\Achievements\AchieveLoginError;
use App\Http\Resources\Internal\Achievements\AchieveLoginSuccess;
use App\Http\Resources\Internal\Achievements\ChooseBonusItemResult;
use App\Http\Resources\Internal\Achievements\GetAchievementsResult;
use App\Http\Resources\Internal\Achievements\IncreaseAchievementResult;
use App\Http\Resources\Internal\Achievements\SyncInvestedAwardPointsResult;
use App\Models\Wormix\Achievement;
use App\Models\Wormix\AchievementBonusItem;
use App\Models\Wormix\AchievementSession;
use App\Models\Wormix\UserAchievement;
use App\Models\Wormix\UserProfile;
use App\Models\Wormix\UserWeapon;
use App\Models\Wormix\WormData;
use App\Modules\UserSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AchievementController extends Controller
{
    public function login(AchieveLoginRequest $request)
    {
        try {
            $session = new UserSession((int) $request->json('Id'));
        } catch (\Exception) {
            return $this->loginError(1);
        }

        // Achievements connects after the main login, so logged_in must not be checked here.
        $authKey = $session->getAuthKey();
        if ($authKey === '' || ! hash_equals($authKey, (string) $request->json('AuthKey'))) {
            return $this->loginError(1);
        }

        // Each login starts a new independent sequence; achievement progress stays persistent.
        try {
            $achievementSession = AchievementSession::query()->updateOrCreate(
                ['user_id' => $session->getSessionUser()->id],
                [
                    'session_id' => (string) Str::uuid(),
                    'last_sequence' => 0,
                    'last_result' => null,
                ]
            );

            return [
                'type' => 'AchieveLoginSuccess',
                'data' => new AchieveLoginSuccess($achievementSession),
            ];
        } catch (\Throwable $exception) {
            Log::error('Achievements login error', [
                'user_id' => $session->getSessionUser()->id,
                'exception' => $exception,
            ]);

            return $this->loginError(3);
        }
    }

    public function getAchievements(GetAchievementsRequest $request)
    {
        $profileId = (int) $request->json('ProfileId');
        // Return every achievement, including zero values, and append saved stats IDs.
        $stored = UserAchievement::query()
            ->where('user_id', $profileId)
            ->pluck('value', 'achievement_id')
            ->map(fn ($value) => (int) $value)
            ->toArray();

        $ids = array_values(array_unique(array_merge(
            range(0, 28),
            array_map('intval', array_keys($stored))
        )));
        sort($ids);

        $currentUserId = (int) $request->json('internal_user_id');

        return [
            'data' => new GetAchievementsResult([
                'ProfileId' => (string) $profileId,
                'AchievementsIndex' => $ids,
                'Achievements' => array_map(
                    fn (int $id) => min(65535, $stored[$id] ?? 0),
                    $ids
                ),
                'InvestedAwardPoints' => $profileId === $currentUserId
                    ? $this->getInvestedAwardPoints($currentUserId)
                    : -1,
            ]),
        ];
    }

    public function increase(IncreaseAchievementsRequest $request)
    {
        $result = DB::transaction(function () use ($request) {
            $userId = (int) $request->json('internal_user_id');
            $session = AchievementSession::query()
                ->where('id', $request->json('achievement_session_row_id'))
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($session === null || $session->session_id !== $request->json('achievement_session_id')) {
                throw ValidationException::withMessages([
                    'SessionId' => ['Invalid achievements session.'],
                ]);
            }

            $timeScale = (int) $request->json('TimeScale');
            // A repeated sequence is a retry: replay the DTO without granting awards again.
            if ($timeScale === (int) $session->last_sequence && $session->last_result !== null) {
                return $session->last_result;
            }

            if ($timeScale !== (int) $session->last_sequence + 1) {
                throw ValidationException::withMessages([
                    'TimeScale' => ['Unexpected achievements sequence.'],
                ]);
            }

            // The profile lock also serializes bonus selection with progress updates.
            $profile = UserProfile::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();
            $ids = array_map('intval', $request->json('AchievementsIndex'));
            $rises = array_map('intval', $request->json('AchievementsRise'));
            $definitions = Achievement::query()->get()->keyBy('achievement_id');
            $progressRows = UserAchievement::query()
                ->where('user_id', $userId)
                ->whereIn('achievement_id', $ids)
                ->lockForUpdate()
                ->get()
                ->keyBy('achievement_id');

            $values = [];
            $thresholdIds = [];
            $thresholdOldValues = [];
            $awards = ['money' => 0, 'real_money' => 0, 'reaction_rate' => 0];

            foreach ($ids as $index => $id) {
                $progress = $progressRows->get($id);
                $oldValue = $progress === null ? 0 : (int) $progress->value;
                $newValue = max(0, min(65535, $oldValue + $rises[$index]));

                if ($progress === null) {
                    $progress = new UserAchievement([
                        'user_id' => $userId,
                        'achievement_id' => $id,
                    ]);
                }

                $progress->value = $newValue;
                $progress->save();
                $values[] = $newValue;

                if (! $definitions->has($id)) {
                    continue;
                }

                // Only thresholds crossed by this update grant money, rubies or reaction.
                $thresholdCrossed = false;
                foreach ($definitions->get($id)->awards as $award) {
                    if ($oldValue >= $award['required_value'] || $newValue < $award['required_value']) {
                        continue;
                    }

                    $thresholdCrossed = true;
                    $awards['money'] += $award['money'];
                    $awards['real_money'] += $award['real_money'];
                    $awards['reaction_rate'] += $award['reaction_rate'];
                }

                if ($thresholdCrossed) {
                    $thresholdIds[] = $id;
                    $thresholdOldValues[] = $oldValue;
                }
            }

            $profile->money += $awards['money'];
            $profile->real_money += $awards['real_money'];
            $profile->reaction_rate += $awards['reaction_rate'];
            $profile->save();

            $result = [
                'AchievementsIndex' => $ids,
                'AchievementsValues' => $values,
                'ThresholdAchievmensIndex' => $thresholdIds,
                'ThresholdAchievmensOldValues' => $thresholdOldValues,
                'TimeSequence' => $timeScale,
                'InvestedAwardPoints' => $this->getInvestedAwardPoints($userId),
            ];

            // Saving the full response makes a lost HTTP response safe to retry.
            $session->last_sequence = $timeScale;
            $session->last_result = $result;
            $session->save();

            return $result;
        });

        return ['data' => new IncreaseAchievementResult($result)];
    }

    public function chooseBonus(ChooseBonusItemRequest $request)
    {
        $itemId = (int) $request->json('ItemId');
        $userId = (int) $request->json('internal_user_id');

        $result = DB::transaction(function () use ($userId, $itemId) {
            UserProfile::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            $bonusItem = AchievementBonusItem::query()->where('item_id', $itemId)->first();
            $userWeapon = UserWeapon::query()
                ->where('owner_id', $userId)
                ->where('weapon_id', $itemId)
                ->lockForUpdate()
                ->first();
            $investedPoints = $this->getInvestedAwardPoints($userId);

            // The client opens the next item tier after each invested reward.
            if (
                $bonusItem === null
                || $bonusItem->level > $investedPoints + 1
                || ($userWeapon !== null && (int) $userWeapon->count === -1)
            ) {
                return ChooseBonusItemResult::MinRequirementsError;
            }

            // Every completed 1000-point block pays for one bonus item.
            $availablePoints = intdiv(
                $this->getAchievementPoints($userId),
                config('wormix.achievements.points_per_reward')
            ) - $investedPoints;

            if ($availablePoints <= 0) {
                return ChooseBonusItemResult::NotEnoughMoney;
            }

            $userWeapon ??= new UserWeapon;
            $userWeapon->owner_id = $userId;
            $userWeapon->weapon_id = $itemId;
            $userWeapon->count = -1;
            $userWeapon->expire_at = -1;
            $userWeapon->save();

            // Preserve the race encoded in hat when equipping an achievement item.
            if ($itemId >= WormixTrashHelper::STUFF_START_INDEX) {
                $worm = WormData::query()
                    ->where('owner_id', $userId)
                    ->lockForUpdate()
                    ->firstOrFail();
                [$raceId] = WormixTrashHelper::getRaceAndHatIds($worm->hat);
                $worm->hat = WormixTrashHelper::getHatByRaceAndHatIds($itemId, $raceId);
                $worm->save();
            }

            return ChooseBonusItemResult::Success;
        });

        return [
            'data' => new ChooseBonusItemResult([
                'Result' => $result,
                'ItemId' => $itemId,
            ]),
        ];
    }

    public function syncInvested(SyncInvestedAwardPointsRequest $request)
    {
        return [
            'data' => new SyncInvestedAwardPointsResult([
                'Points' => $this->getInvestedAwardPoints((int) $request->json('internal_user_id')),
            ]),
        ];
    }

    private function getAchievementPoints(int $userId): int
    {
        $values = UserAchievement::query()
            ->where('user_id', $userId)
            ->pluck('value', 'achievement_id');
        $points = 0;

        // Points come from completed thresholds, not from raw achievement values.
        foreach (Achievement::query()->get() as $achievement) {
            $value = (int) ($values[$achievement->achievement_id] ?? 0);
            foreach ($achievement->awards as $award) {
                if ($value >= $award['required_value']) {
                    $points += $award['points'];
                }
            }
        }

        return $points;
    }

    private function getInvestedAwardPoints(int $userId): int
    {
        // This is the same ownership rule the client uses during invested-points sync.
        $itemIds = AchievementBonusItem::query()->pluck('item_id');

        return UserWeapon::query()
            ->where('owner_id', $userId)
            ->whereIn('weapon_id', $itemIds)
            ->where('count', -1)
            ->distinct()
            ->count('weapon_id');
    }

    private function loginError(int $code): array
    {
        return [
            'type' => 'AchieveLoginError',
            'data' => new AchieveLoginError(['Code' => $code]),
        ];
    }
}
