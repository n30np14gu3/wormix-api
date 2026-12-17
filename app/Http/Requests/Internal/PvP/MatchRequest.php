<?php

namespace App\Http\Requests\Internal\PvP;

use Illuminate\Foundation\Http\FormRequest;

class MatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'internal_user_id' => 'required|integer|exists:users,id',
            'RequesterId' => 'required|integer|same:internal_user_id',
            'CandidateIds' => 'present|array|max:64',
            'CandidateIds.*' => 'required|integer|distinct|exists:users,id',
            'Wager' => 'required|integer|min:1',
            'MapId' => 'required|integer|min:0|max:4294967295',
            'Seed' => 'required|integer',
            'FirstPlayerIsRequester' => 'required|boolean',
        ];
    }
}
