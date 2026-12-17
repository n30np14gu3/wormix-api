<?php

namespace App\Http\Requests\Internal\PvP;

use Illuminate\Foundation\Http\FormRequest;

class FinishRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'internal_user_id' => 'required|integer|exists:users,id',
            'BattleId' => 'required|integer|min:1',
            'WinnerId' => 'nullable|integer|exists:users,id',
            'Reason' => 'required|string|max:32',
        ];
    }
}
