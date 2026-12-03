<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Team;

use App\Http\Controllers\Controller;
use App\Http\Resources\TeamResource;
use App\Models\Team;

class ShowTeamController extends Controller
{
    public function __invoke(Team $team): TeamResource
    {
        return new TeamResource($team->load('players'));
    }
}
