<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Championship;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChampionshipRequest;
use App\Http\Resources\ChampionshipResource;
use App\Models\Championship;
use App\Models\Team;
use App\Services\RoundRobinDrawService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreChampionshipController extends Controller
{
    public function __invoke(StoreChampionshipRequest $request, RoundRobinDrawService $drawService): ChampionshipResource
    {
        return DB::transaction(function () use ($request, $drawService): ChampionshipResource {
            $teamIds = Team::orderBy('id')->lockForUpdate()->pluck('id');

            if ($teamIds->count() < 2) {
                throw ValidationException::withMessages(['teams' => 'At least two teams are required to create a championship.']);
            }

            $championship = Championship::create($request->validated());
            $championship->teams()->attach($teamIds);

            foreach ($drawService->draw($teamIds->all()) as $pairing) {
                $championship->matches()->create($pairing);
            }

            return new ChampionshipResource(
                $championship->load(['teams.players', 'matches'])->loadCount(['teams', 'matches']),
            );
        });
    }
}
