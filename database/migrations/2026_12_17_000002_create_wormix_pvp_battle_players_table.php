<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wormix_pvp_battle_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('battle_id')->constrained('wormix_pvp_battles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('level');
            $table->unsignedInteger('team_level');
            $table->unsignedInteger('rating_before');
            $table->unsignedInteger('rating_after')->nullable();
            $table->integer('rating_delta')->default(0);
            $table->integer('money_delta')->default(0);
            $table->tinyInteger('outcome')->nullable();
            $table->boolean('inventory_processed')->default(false);
            $table->timestamps();

            $table->unique(['battle_id', 'user_id']);
            $table->index(['user_id', 'inventory_processed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wormix_pvp_battle_players');
    }
};
