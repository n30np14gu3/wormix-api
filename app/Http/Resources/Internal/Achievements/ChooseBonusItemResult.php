<?php

namespace App\Http\Resources\Internal\Achievements;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChooseBonusItemResult extends JsonResource
{
    public const Success = 0;

    public const Error = 1;

    public const MinRequirementsError = 2;

    public const NotEnoughMoney = 3;

    public function toArray(Request $request): array
    {
        return $this->resource;
    }
}
