<?php

namespace App\Models\Wormix;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PvpBattlePlayer extends Model
{
    protected $table = 'wormix_pvp_battle_players';

    protected $fillable = [
        'battle_id',
        'user_id',
        'level',
        'team_level',
        'rating_before',
        'rating_after',
        'rating_delta',
        'money_delta',
        'outcome',
        'inventory_processed',
    ];

    protected $casts = [
        'inventory_processed' => 'boolean',
    ];

    public function battle(): BelongsTo
    {
        return $this->belongsTo(PvpBattle::class, 'battle_id');
    }
}
