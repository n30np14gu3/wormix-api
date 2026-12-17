<?php

namespace App\Http\Resources\Internal\PvP;

use App\Http\Resources\Internal\Account\UserProfileStructure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatchPlayer extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'ProfileId' => $this['ProfileId'],
            'Profile' => new UserProfileStructure($this['Profile']),
        ];
    }
}
