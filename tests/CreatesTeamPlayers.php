<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Support\Facades\DB;

trait CreatesTeamPlayers
{
    protected function createTeamPlayer(?int $teamId, ?int $playerId, ?string $role): void
    {
        DB::table('team_player')->insert([
            'team_id' => $teamId,
            'player_id' => $playerId,
            'role' => $role,
        ]);
    }
}
