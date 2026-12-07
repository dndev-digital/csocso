<?php

declare(strict_types=1);

namespace App\Services;

/**
 * @phpstan-type Standing array{rank: int, team_id: int, team_name: string, played: int, wins: int, losses: int, points: int, goals_for: int, goals_against: int}
 */
class ChampionshipStandingsService
{
    /**
     * @param  list<Standing>  $rows  Aggregated totals for participating teams.
     * @param  list<array{winner_id: int, loser_id: int}>  $headToHead  Completed outcomes within tied groups.
     * @return list<Standing>
     */
    public function calculate(array $rows, array $headToHead): array
    {
        $wins = [];
        foreach ($headToHead as $result) {
            $wins[$result['winner_id']][$result['loser_id']] = true;
        }

        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['points']][] = $row;
        }
        krsort($groups, SORT_NUMERIC);

        $standings = [];
        foreach ($groups as $group) {
            foreach ($this->orderTiedTeams($group, $wins) as $row) {
                $row['rank'] = count($standings) + 1;
                $standings[] = $row;
            }
        }

        return $standings;
    }

    /**
     * @param  list<Standing>  $teams
     * @param  array<int, array<int, true>>  $wins
     * @return list<Standing>
     */
    private function orderTiedTeams(array $teams, array $wins): array
    {
        if (count($teams) < 2) {
            return $teams;
        }

        $groups = [];
        foreach ($teams as $team) {
            $points = 0;
            foreach ($teams as $opponent) {
                if (isset($wins[$team['team_id']][$opponent['team_id']])) {
                    $points++;
                }
            }
            $groups[$points][] = $team;
        }

        if (count($groups) === 1) {
            usort($teams, fn (array $first, array $second): int => $first['team_id'] <=> $second['team_id']);

            return $teams;
        }

        krsort($groups, SORT_NUMERIC);
        $ordered = [];
        foreach ($groups as $group) {
            array_push($ordered, ...$this->orderTiedTeams($group, $wins));
        }

        return $ordered;
    }
}
