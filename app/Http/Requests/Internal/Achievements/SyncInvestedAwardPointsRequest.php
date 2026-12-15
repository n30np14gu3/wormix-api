<?php

namespace App\Http\Requests\Internal\Achievements;

use Illuminate\Foundation\Http\FormRequest;

class SyncInvestedAwardPointsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'internal_user_id' => 'required|integer|exists:users,id',
            'SessionKey' => 'required|string',
        ];
    }
}
