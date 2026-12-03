<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Support\Facades\DB;

trait CreatesMatches
{
    protected function createMatch(
        ?int $championshipId,
        ?int $team1Id,
        ?int $team2Id,
        ?int $goals1 = null,
        ?int $goals2 = null,
        ?string $playedAt = null,
    ): int {
        return DB::table('matches')->insertGetId([
            'championship_id' => $championshipId,
            'team1_id' => $team1Id,
            'team2_id' => $team2Id,
            'goals1' => $goals1,
            'goals2' => $goals2,
            'played_at' => $playedAt,
        ]);
    }
}
