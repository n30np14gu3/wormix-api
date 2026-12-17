<?php

namespace App\Http\Requests\Internal\Achievements;

use Illuminate\Foundation\Http\FormRequest;

class IncreaseAchievementsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'internal_user_id' => 'required|integer|exists:users,id',
            'achievement_session_row_id' => 'required|integer|exists:wormix_achievement_sessions,id',
            'achievement_session_id' => 'required|string',
            'SessionId' => 'required|string|same:achievement_session_id',
            'AchievementsIndex' => 'required|array|min:1|max:256',
            'AchievementsIndex.*' => 'required|integer|min:0|max:255|distinct',
            'AchievementsRise' => 'required|array|min:1|max:256',
            'AchievementsRise.*' => 'required|integer|min:-32768|max:32767',
            'TimeScale' => 'required|integer|min:0|max:4294967295',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (count($this->json('AchievementsIndex', [])) !== count($this->json('AchievementsRise', []))) {
                $validator->errors()->add('AchievementsRise', 'Achievements indexes and rises must have the same length.');
            }
        });
    }
}
