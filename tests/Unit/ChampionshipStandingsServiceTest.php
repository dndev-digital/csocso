<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ChampionshipStandingsService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/** @phpstan-import-type Standing from ChampionshipStandingsService */
class ChampionshipStandingsServiceTest extends TestCase
{
    #[Test]
    public function an_empty_championship_has_no_standings(): void
    {
        $this->assertSame([], (new ChampionshipStandingsService)->calculate([], []));
    }

    #[Test]
    public function teams_without_results_have_zero_totals_and_stable_ranks(): void
    {
        $standings = (new ChampionshipStandingsService)->calculate($this->totals([9 => 0, 3 => 0, 7 => 0]), []);

        $this->assertSame([3, 7, 9], array_column($standings, 'team_id'));
        $this->assertSame([1, 2, 3], array_column($standings, 'rank'));
        foreach ($standings as $row) {
            $this->assertSame(0, $row['played']);
            $this->assertSame(0, $row['wins']);
            $this->assertSame(0, $row['losses']);
            $this->assertSame(0, $row['points']);
            $this->assertSame(0, $row['goals_for']);
            $this->assertSame(0, $row['goals_against']);
        }
    }

    #[Test]
    public function ranking_preserves_aggregated_totals(): void
    {
        $row = ['rank' => 0, 'team_id' => 1, 'team_name' => 'Team 1', 'played' => 3, 'wins' => 2, 'losses' => 1, 'points' => 2, 'goals_for' => 22, 'goals_against' => 14];

        $standings = (new ChampionshipStandingsService)->calculate([$row], []);

        $this->assertSame([[...$row, 'rank' => 1]], $standings);
    }

    #[Test]
    public function total_points_take_priority_over_head_to_head_results(): void
    {
        $standings = (new ChampionshipStandingsService)->calculate($this->totals([1 => 1, 2 => 2, 3 => 0, 4 => 0]), [
            ['winner_id' => 1, 'loser_id' => 2],
        ]);

        $this->assertSame([2, 1, 3, 4], array_column($standings, 'team_id'));
        $this->assertSame([2, 1, 0, 0], array_column($standings, 'points'));
    }

    #[Test]
    public function head_to_head_winner_precedes_an_equal_points_team_regardless_of_id(): void
    {
        $standings = (new ChampionshipStandingsService)->calculate($this->totals([1 => 1, 2 => 1, 3 => 0]), [
            ['winner_id' => 2, 'loser_id' => 1],
        ]);

        $this->assertSame([2, 1, 3], array_column($standings, 'team_id'));
    }

    #[Test]
    public function equal_points_without_a_head_to_head_result_use_team_id(): void
    {
        $standings = (new ChampionshipStandingsService)->calculate($this->totals([4 => 0, 3 => 1, 2 => 1, 1 => 0]), []);

        $this->assertSame([2, 3, 1, 4], array_column($standings, 'team_id'));
    }

    #[Test]
    public function tied_groups_use_internal_wins_then_head_to_head_within_remaining_subgroups(): void
    {
        $standings = (new ChampionshipStandingsService)->calculate($this->totals([1 => 2, 2 => 2, 3 => 2, 4 => 0, 5 => 0]), [
            ['winner_id' => 3, 'loser_id' => 1], ['winner_id' => 1, 'loser_id' => 2],
        ]);

        $this->assertSame([3, 1, 2, 4, 5], array_column($standings, 'team_id'));
        $this->assertSame([2, 2, 2, 0, 0], array_column($standings, 'points'));
    }

    #[Test]
    public function circular_ties_have_stable_ordering_independent_of_input_order(): void
    {
        $outcomes = [['winner_id' => 1, 'loser_id' => 2], ['winner_id' => 2, 'loser_id' => 3], ['winner_id' => 3, 'loser_id' => 1]];
        $service = new ChampionshipStandingsService;
        $standings = $service->calculate($this->totals([3 => 1, 1 => 1, 2 => 1]), $outcomes);

        $this->assertSame([1, 2, 3], array_column($standings, 'team_id'));
        $this->assertSame($standings, $service->calculate($this->totals([2 => 1, 3 => 1, 1 => 1]), array_reverse($outcomes)));
    }

    /**
     * @param  array<int, int>  $pointsByTeam
     * @return list<Standing>
     */
    private function totals(array $pointsByTeam): array
    {
        $rows = [];
        foreach ($pointsByTeam as $id => $points) {
            $rows[] = ['rank' => 0, 'team_id' => $id, 'team_name' => 'Team '.$id, 'played' => $points, 'wins' => $points, 'losses' => 0, 'points' => $points, 'goals_for' => $points * 10, 'goals_against' => 0];
        }

        return $rows;
    }
}
