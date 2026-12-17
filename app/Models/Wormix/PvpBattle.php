<?php

namespace App\Models\Wormix;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PvpBattle extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_FINISHED = 'finished';

    protected $table = 'wormix_pvp_battles';

    protected $fillable = [
        'wager',
        'map_id',
        'seed',
        'first_player_id',
        'reagents',
        'status',
        'winner_id',
        'end_reason',
        'finished_at',
    ];

    protected $casts = [
        'reagents' => 'array',
        'finished_at' => 'datetime',
    ];

    public function players(): HasMany
    {
        return $this->hasMany(PvpBattlePlayer::class, 'battle_id');
    }
}
