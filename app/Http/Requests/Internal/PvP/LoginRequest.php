<?php

namespace App\Http\Requests\Internal\PvP;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'internal_user_id' => 'required|integer|exists:users,id',
            'ProfileId' => 'required|integer|same:internal_user_id',
            'BattleId' => 'required|integer|min:1',
            'AuthKey' => 'required|string',
        ];
    }
}
