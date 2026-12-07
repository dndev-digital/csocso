<?php

namespace App;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use App\Models\Team;

class Standings
{
    /** @return list<array<string, int|string>> */
    public function table(Championship $championship): array
    {
        $games = $championship->matches()->whereNotNull('goals1')->get();
        $rows = [];
        foreach ($championship->teams()->orderBy('name')->get() as $team) {
            $rows[$team->id] = ['team_id' => $team->id, 'name' => $team->name, 'played' => 0, 'wins' => 0, 'losses' => 0, 'points' => 0, 'goals_for' => 0, 'goals_against' => 0, 'goal_difference' => 0, 'mini_points' => 0];
        }
        foreach ($games as $game) {
            foreach ([[$game->team1_id, $game->goals1, $game->goals2], [$game->team2_id, $game->goals2, $game->goals1]] as [$id, $scored, $conceded]) {
                $rows[$id]['played']++;
                $rows[$id]['goals_for'] += $scored;
                $rows[$id]['goals_against'] += $conceded;
                $rows[$id]['goal_difference'] += $scored - $conceded;
                $rows[$id][$scored > $conceded ? 'wins' : 'losses']++;
                $rows[$id]['points'] += $scored > $conceded ? 1 : 0;
            }
        }
        foreach ($games as $game) {
            if ($rows[$game->team1_id]['points'] === $rows[$game->team2_id]['points']) {
                $winner = $game->goals1 > $game->goals2 ? $game->team1_id : $game->team2_id;
                $rows[$winner]['mini_points']++;
            }
        }
        $rows = array_values($rows);
        usort($rows, function (array $first, array $second): int {
            foreach (['points', 'mini_points', 'goal_difference', 'goals_for'] as $key) {
                if ($first[$key] !== $second[$key]) {
                    return $second[$key] <=> $first[$key];
                }
            }

            return strcoll($first['name'], $second['name']) ?: $first['team_id'] <=> $second['team_id'];
        });
        foreach ($rows as $index => &$row) {
            $row['rank'] = $index + 1;
            unset($row['mini_points']);
        }

        return $rows;
    }

    /** @return list<array{team_id: int, name: string, count: int}> */
    public function crawlers(?Championship $championship = null): array
    {
        $teams = $championship ? $championship->teams()->get() : Team::all();
        $rows = [];
        foreach ($teams as $team) {
            $rows[$team->id] = ['team_id' => $team->id, 'name' => $team->name, 'count' => 0];
        }
        $query = ChampionshipMatch::query()->whereNotNull('goals1');
        if ($championship) {
            $query->where('championship_id', $championship->id);
        }
        foreach ($query->get() as $game) {
            if ($game->goals1 === 0) {
                $rows[$game->team1_id]['count']++;
            }
            if ($game->goals2 === 0) {
                $rows[$game->team2_id]['count']++;
            }
        }
        $rows = array_values($rows);
        usort($rows, fn (array $a, array $b): int => ($b['count'] <=> $a['count']) ?: strcoll($a['name'], $b['name']));

        return $rows;
    }
}
