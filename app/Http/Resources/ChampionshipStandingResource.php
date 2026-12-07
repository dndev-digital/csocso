<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Services\ChampionshipStandingsService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @phpstan-import-type Standing from ChampionshipStandingsService */
class ChampionshipStandingResource extends JsonResource
{
    /** @return array{rank: int, team: array{id: int, name: string}, played: int, wins: int, losses: int, points: int, goals_for: int, goals_against: int} */
    public function toArray(Request $request): array
    {
        /** @var Standing $standing */
        $standing = $this->resource;

        return [
            'rank' => $standing['rank'],
            'team' => ['id' => $standing['team_id'], 'name' => $standing['team_name']],
            'played' => $standing['played'],
            'wins' => $standing['wins'],
            'losses' => $standing['losses'],
            'points' => $standing['points'],
            'goals_for' => $standing['goals_for'],
            'goals_against' => $standing['goals_against'],
        ];
    }
}
