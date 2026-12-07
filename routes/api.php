<?php

use App\Http\Controllers\Api\Championship\DestroyChampionshipController;
use App\Http\Controllers\Api\Championship\ListChampionshipsController;
use App\Http\Controllers\Api\Championship\ShowChampionshipController;
use App\Http\Controllers\Api\Championship\ShowChampionshipStandingsController;
use App\Http\Controllers\Api\Championship\StoreChampionshipController;
use App\Http\Controllers\Api\Championship\UpdateChampionshipController;
use App\Http\Controllers\Api\ChampionshipMatch\StoreMatchResultController;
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
use App\Http\Controllers\TournamentController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('match-results', StoreMatchResultController::class)->name('match-results.store');

    Route::get('championships', ListChampionshipsController::class)->name('championships.index');
    Route::post('championships', StoreChampionshipController::class)->name('championships.store');
    Route::get('championships/{championship}/standings', ShowChampionshipStandingsController::class)->name('championships.standings');
    Route::get('championships/{championship}', ShowChampionshipController::class)->name('championships.show');
    Route::match(['put', 'patch'], 'championships/{championship}', UpdateChampionshipController::class)->name('championships.update');
    Route::delete('championships/{championship}', DestroyChampionshipController::class)->name('championships.destroy');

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

Route::get('/crawlers', [TournamentController::class, 'crawlers']);
Route::get('/championships/{championship}', [TournamentController::class, 'show']);
Route::get('/championships/{championship}/matches', [TournamentController::class, 'matches']);
Route::get('/championships/{championship}/standings', [TournamentController::class, 'standings']);
Route::post('/results', [TournamentController::class, 'result']);
Route::put('/results/{game}', [TournamentController::class, 'result'])->whereNumber('game');
Route::group(['where' => ['entity' => 'players|teams|championships', 'id' => '[0-9]+']], function (): void {
    Route::get('/{entity}', [TournamentController::class, 'index']);
    Route::post('/{entity}', [TournamentController::class, 'store']);
    Route::put('/{entity}/{id}', [TournamentController::class, 'update']);
    Route::delete('/{entity}/{id}', [TournamentController::class, 'destroy']);
});
