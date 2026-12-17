<?php

namespace App\Models\Wormix;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $session_id
 * @property int $last_sequence
 * @property array|null $last_result
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property User $user
 */
class AchievementSession extends Model
{
    protected $table = 'wormix_achievement_sessions';

    protected $fillable = [
        'user_id',
        'session_id',
        'last_sequence',
        'last_result',
    ];

    protected $casts = [
        'last_result' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
