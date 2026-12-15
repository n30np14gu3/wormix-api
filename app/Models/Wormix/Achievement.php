<?php

namespace App\Models\Wormix;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $achievement_id
 * @property array $awards
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Collection<int, UserAchievement> $user_progress
 */
class Achievement extends Model
{
    protected $table = 'wormix_achievements';

    protected $fillable = [
        'achievement_id',
        'awards',
    ];

    protected $casts = [
        'awards' => 'array',
    ];

    public function user_progress(): HasMany
    {
        return $this->hasMany(UserAchievement::class, 'achievement_id', 'achievement_id');
    }
}
