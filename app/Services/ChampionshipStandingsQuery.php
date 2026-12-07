<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;

/** @phpstan-import-type Standing from ChampionshipStandingsService */
class ChampionshipStandingsQuery
{
    /** @return list<Standing> */
    public function totals(Championship $championship): array
    {
        $playedMatches = fn (Builder $query): Builder => $this->playedMatches($query, $championship);

        $totals = $championship->teams()
            ->select('teams.id', 'teams.name')
            ->withCount([
                'matchesAsTeam1 as team1_played' => $playedMatches,
                'matchesAsTeam2 as team2_played' => $playedMatches,
                'matchesAsTeam1 as team1_wins' => fn (Builder $query): Builder => $playedMatches($query)->whereColumn('goals1', '>', 'goals2'),
                'matchesAsTeam2 as team2_wins' => fn (Builder $query): Builder => $playedMatches($query)->whereColumn('goals2', '>', 'goals1'),
            ])
            ->withSum(['matchesAsTeam1 as team1_goals_for' => $playedMatches], 'goals1')
            ->withSum(['matchesAsTeam2 as team2_goals_for' => $playedMatches], 'goals2')
            ->withSum(['matchesAsTeam1 as team1_goals_against' => $playedMatches], 'goals2')
            ->withSum(['matchesAsTeam2 as team2_goals_against' => $playedMatches], 'goals1')
            ->get()->map(function (Team $team): array {
                $played = (int) $team->getAttribute('team1_played') + (int) $team->getAttribute('team2_played');
                $wins = (int) $team->getAttribute('team1_wins') + (int) $team->getAttribute('team2_wins');

                return [
                    'rank' => 0,
                    'team_id' => $team->id,
                    'team_name' => $team->name,
                    'played' => $played,
                    'wins' => $wins,
                    'losses' => $played - $wins,
                    'points' => $wins,
                    'goals_for' => (int) $team->getAttribute('team1_goals_for') + (int) $team->getAttribute('team2_goals_for'),
                    'goals_against' => (int) $team->getAttribute('team1_goals_against') + (int) $team->getAttribute('team2_goals_against'),
                ];
            })->all();

        usort($totals, fn (array $first, array $second): int => ($second['points'] <=> $first['points']) ?: ($first['team_id'] <=> $second['team_id']));

        return $totals;
    }

    /**
     * @param  list<Standing>  $totals
     * @return list<array{winner_id: int, loser_id: int}>
     */
    public function headToHead(Championship $championship, array $totals): array
    {
        $groups = [];
        foreach ($totals as $row) {
            if ($row['points'] > 0) {
                $groups[$row['points']][] = $row['team_id'];
            }
        }
        $tiedGroups = array_values(array_filter($groups, fn (array $ids): bool => count($ids) > 1));

        if ($tiedGroups === []) {
            return [];
        }

        return $this->playedMatches(ChampionshipMatch::query(), $championship)
            ->where(function (Builder $query) use ($tiedGroups): void {
                foreach ($tiedGroups as $ids) {
                    $query->orWhere(function (Builder $pair) use ($ids): void {
                        $pair->whereIn('team1_id', $ids)->whereIn('team2_id', $ids);
                    });
                }
            })
            ->get(['team1_id', 'team2_id', 'goals1', 'goals2'])
            ->map(fn (ChampionshipMatch $match): array => [
                'winner_id' => $match->goals1 > $match->goals2 ? $match->team1_id : $match->team2_id,
                'loser_id' => $match->goals1 > $match->goals2 ? $match->team2_id : $match->team1_id,
            ])->all();
    }

    /**
     * @param  Builder<ChampionshipMatch>  $query
     * @return Builder<ChampionshipMatch>
     */
    private function playedMatches(Builder $query, Championship $championship): Builder
    {
        return $query->where('championship_id', $championship->id)->whereNotNull('played_at');
    }
}
