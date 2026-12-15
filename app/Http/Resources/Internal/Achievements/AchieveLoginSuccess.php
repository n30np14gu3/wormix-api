<?php

namespace App\Http\Resources\Internal\Achievements;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AchieveLoginSuccess extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'SessionId' => $this->session_id,
            'LoginTime' => $this->last_sequence,
        ];
    }
}
