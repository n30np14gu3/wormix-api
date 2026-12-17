<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wormix_pvp_battles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('wager');
            $table->unsignedInteger('map_id');
            $table->integer('seed');
            $table->foreignId('first_player_id')->constrained('users')->cascadeOnDelete();
            $table->json('reagents');
            $table->string('status', 16)->index();
            $table->foreignId('winner_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('end_reason', 32)->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wormix_pvp_battles');
    }
};
