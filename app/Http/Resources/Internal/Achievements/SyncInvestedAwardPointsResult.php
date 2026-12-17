<?php

namespace App\Http\Resources\Internal\Achievements;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SyncInvestedAwardPointsResult extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['Points' => $this->resource['Points']];
    }
}
