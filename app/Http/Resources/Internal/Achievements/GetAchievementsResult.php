<?php

namespace App\Http\Resources\Internal\Achievements;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GetAchievementsResult extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource;
    }
}
