<?php

declare(strict_types=1);

namespace App\Services;

class RoundRobinDrawService
{
    /**
     * @param  list<int>  $teamIds
     * @return list<array{team1_id: int, team2_id: int}>
     */
    public function draw(array $teamIds): array
    {
        $pairings = [];

        foreach ($teamIds as $index => $team1Id) {
            foreach (array_slice($teamIds, $index + 1) as $team2Id) {
                $pairings[] = [
                    'team1_id' => $team1Id,
                    'team2_id' => $team2Id,
                ];
            }
        }

        return $pairings;
    }
}
