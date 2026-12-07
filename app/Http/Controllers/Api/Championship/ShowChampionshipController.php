<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Championship;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChampionshipResource;
use App\Models\Championship;

class ShowChampionshipController extends Controller
{
    public function __invoke(Championship $championship): ChampionshipResource
    {
        return new ChampionshipResource(
            $championship->load(['teams.players', 'matches'])->loadCount(['teams', 'matches']),
        );
    }
}
