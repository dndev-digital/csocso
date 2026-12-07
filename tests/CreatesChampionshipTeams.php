<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Support\Facades\DB;

trait CreatesChampionshipTeams
{
    protected function createChampionshipTeam(?int $championshipId, ?int $teamId): void
    {
        DB::table('championship_team')->insert([
            'championship_id' => $championshipId,
            'team_id' => $teamId,
        ]);
    }
}
