<?php

namespace App\Http\Requests\Internal\Achievements;

use Illuminate\Foundation\Http\FormRequest;

class AchieveLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ApplicationId' => 'required|string|max:255',
            'SocialNetworkId' => 'required|string|max:255',
            'Id' => 'required|integer|min:1',
            'AuthKey' => 'required|string|max:255',
            'SendAchievements' => 'required|boolean',
        ];
    }
}
