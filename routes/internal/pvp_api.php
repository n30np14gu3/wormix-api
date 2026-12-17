<?php

use App\Http\Controllers\Internal\PvpController;
use Illuminate\Support\Facades\Route;

Route::post('wager/match', [PvpController::class, 'match']);
Route::post('login', [PvpController::class, 'login']);
Route::post('finish', [PvpController::class, 'finish']);
Route::post('end_battle', [PvpController::class, 'endBattle']);
