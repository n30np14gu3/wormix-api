<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wormix_achievements', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('achievement_id')->unique();
            $table->json('awards');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wormix_achievements');
    }
};
