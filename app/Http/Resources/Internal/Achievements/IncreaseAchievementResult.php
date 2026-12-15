<?php

namespace App\Http\Resources\Internal\Achievements;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncreaseAchievementResult extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource;
    }
}
