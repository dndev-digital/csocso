<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Championship;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/** @phpstan-import-type Standing from ChampionshipStandingsService */
class ChampionshipStandingsQuery
{
    /** @return list<Standing> */
    public function totals(Championship $championship): array
    {
        $playedMatches = DB::table('matches')->where('championship_id', $championship->id)->whereNotNull('played_at');
        $firstTeam = (clone $playedMatches)->selectRaw(
            'team1_id AS team_id, goals1 AS goals_for, goals2 AS goals_against, CASE WHEN goals1 > goals2 THEN 1 ELSE 0 END AS won',
        );
        $secondTeam = (clone $playedMatches)->selectRaw(
            'team2_id AS team_id, goals2 AS goals_for, goals1 AS goals_against, CASE WHEN goals2 > goals1 THEN 1 ELSE 0 END AS won',
        );
        $totals = DB::query()->fromSub($firstTeam->unionAll($secondTeam), 'appearances')
            ->select('team_id')
            ->selectRaw('COUNT(*) AS played, SUM(won) AS wins, COUNT(*) - SUM(won) AS losses, SUM(won) AS points')
            ->selectRaw('SUM(goals_for) AS goals_for, SUM(goals_against) AS goals_against')
            ->groupBy('team_id');

        return array_values(DB::table('championship_team AS participants')
            ->join('teams', 'teams.id', '=', 'participants.team_id')
            ->leftJoinSub($totals, 'totals', 'totals.team_id', '=', 'teams.id')
            ->where('participants.championship_id', $championship->id)
            ->select('teams.id AS team_id', 'teams.name AS team_name')
            ->selectRaw('COALESCE(totals.played, 0) AS played, COALESCE(totals.wins, 0) AS wins, COALESCE(totals.losses, 0) AS losses')
            ->selectRaw('COALESCE(totals.points, 0) AS points, COALESCE(totals.goals_for, 0) AS goals_for, COALESCE(totals.goals_against, 0) AS goals_against')
            ->orderByDesc('points')->orderBy('teams.id')
            ->get()->map(fn (stdClass $row): array => [
                'rank' => 0,
                'team_id' => (int) $row->team_id,
                'team_name' => (string) $row->team_name,
                'played' => (int) $row->played,
                'wins' => (int) $row->wins,
                'losses' => (int) $row->losses,
                'points' => (int) $row->points,
                'goals_for' => (int) $row->goals_for,
                'goals_against' => (int) $row->goals_against,
            ])->all());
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

        return array_values(DB::table('matches')
            ->where('championship_id', $championship->id)->whereNotNull('played_at')
            ->where(function (Builder $query) use ($tiedGroups): void {
                foreach ($tiedGroups as $ids) {
                    $query->orWhere(function (Builder $pair) use ($ids): void {
                        $pair->whereIn('team1_id', $ids)->whereIn('team2_id', $ids);
                    });
                }
            })
            ->selectRaw('CASE WHEN goals1 > goals2 THEN team1_id ELSE team2_id END AS winner_id')
            ->selectRaw('CASE WHEN goals1 > goals2 THEN team2_id ELSE team1_id END AS loser_id')
            ->get()->map(fn (stdClass $row): array => [
                'winner_id' => (int) $row->winner_id,
                'loser_id' => (int) $row->loser_id,
            ])->all());
    }
}
