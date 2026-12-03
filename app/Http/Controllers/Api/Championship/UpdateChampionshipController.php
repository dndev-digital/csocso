<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Championship;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateChampionshipRequest;
use App\Http\Resources\ChampionshipResource;
use App\Models\Championship;

class UpdateChampionshipController extends Controller
{
    public function __invoke(UpdateChampionshipRequest $request, Championship $championship): ChampionshipResource
    {
        $championship->update($request->validated());

        return new ChampionshipResource(
            $championship->load(['teams.players', 'matches'])->loadCount(['teams', 'matches']),
        );
    }
}
