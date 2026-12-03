<?php

use App\Http\Controllers\Api\Player\DestroyPlayerController;
use App\Http\Controllers\Api\Player\ListPlayersController;
use App\Http\Controllers\Api\Player\ShowPlayerController;
use App\Http\Controllers\Api\Player\StorePlayerController;
use App\Http\Controllers\Api\Player\UpdatePlayerController;
use App\Http\Controllers\Api\Team\DestroyTeamController;
use App\Http\Controllers\Api\Team\ListTeamsController;
use App\Http\Controllers\Api\Team\ShowTeamController;
use App\Http\Controllers\Api\Team\StoreTeamController;
use App\Http\Controllers\Api\Team\UpdateTeamController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('teams', ListTeamsController::class)->name('teams.index');
    Route::post('teams', StoreTeamController::class)->name('teams.store');
    Route::get('teams/{team}', ShowTeamController::class)->name('teams.show');
    Route::match(['put', 'patch'], 'teams/{team}', UpdateTeamController::class)->name('teams.update');
    Route::delete('teams/{team}', DestroyTeamController::class)->name('teams.destroy');

    Route::get('players', ListPlayersController::class)->name('players.index');
    Route::post('players', StorePlayerController::class)->name('players.store');
    Route::get('players/{player}', ShowPlayerController::class)->name('players.show');
    Route::match(['put', 'patch'], 'players/{player}', UpdatePlayerController::class)->name('players.update');
    Route::delete('players/{player}', DestroyPlayerController::class)->name('players.destroy');
});
