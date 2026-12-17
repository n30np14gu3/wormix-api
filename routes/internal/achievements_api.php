<?php

use App\Http\Controllers\Internal\AchievementController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AchievementController::class, 'login']);

Route::middleware(['achievements-auth'])->group(function () {
    Route::post('get', [AchievementController::class, 'getAchievements']);
    Route::post('increase', [AchievementController::class, 'increase']);
    Route::post('choose_bonus', [AchievementController::class, 'chooseBonus']);
});
