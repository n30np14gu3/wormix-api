<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wormix_achievement_bonus_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->unique()->constrained('wormix_weapons')->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->unsignedTinyInteger('position');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wormix_achievement_bonus_items');
    }
};
