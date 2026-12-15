<?php

namespace App\Http\Requests\Internal\Achievements;

use Illuminate\Foundation\Http\FormRequest;

class ChooseBonusItemRequest extends FormRequest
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
            'ItemId' => 'required|integer|min:0',
        ];
    }
}
