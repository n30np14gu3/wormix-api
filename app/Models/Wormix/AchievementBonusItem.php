<?php

namespace App\Models\Wormix;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $item_id
 * @property int $level
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Weapon $item
 */
class AchievementBonusItem extends Model
{
    protected $table = 'wormix_achievement_bonus_items';

    protected $fillable = [
        'item_id',
        'level',
        'position',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Weapon::class, 'item_id', 'id');
    }
}
