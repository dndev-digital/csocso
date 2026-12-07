<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use App\Models\Team;
use App\Services\ChampionshipStandingsQuery;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ChampionshipStandingsApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function an_empty_championship_returns_an_empty_table(): void
    {
        $championship = Championship::factory()->create();

        $this->getJson('/api/v1/championships/'.$championship->id.'/standings')->assertOk()->assertExactJson(['data' => []]);
    }

    #[Test]
    public function all_participants_appear_with_zero_totals_before_results_are_recorded(): void
    {
        $championship = $this->championshipWithTeams(3);
        [$first, $second, $third] = $championship->teams()->orderBy('teams.id')->pluck('teams.id')->all();
        ChampionshipMatch::factory()->for($championship)->create(['team1_id' => $first, 'team2_id' => $second]);
        Team::factory()->withPlayers()->create();

        $response = $this->getJson('/api/v1/championships/'.$championship->id.'/standings')->assertOk()->assertJsonCount(3, 'data');

        $this->assertSame([$first, $second, $third], array_column(array_column($response->json('data'), 'team'), 'id'));
        foreach ($response->json('data') as $row) {
            foreach (['played', 'wins', 'losses', 'points', 'goals_for', 'goals_against'] as $field) {
                $this->assertSame(0, $row[$field]);
            }
        }
    }

    #[Test]
    public function only_played_matches_in_the_requested_championship_affect_the_table(): void
    {
        $championship = $this->championshipWithTeams(3);
        [$first, $second, $third] = $championship->teams()->orderBy('teams.id')->pluck('teams.id')->all();
        ChampionshipMatch::factory()->for($championship)->played()->create(['team1_id' => $first, 'team2_id' => $second, 'goals1' => 9, 'goals2' => 10]);
        ChampionshipMatch::factory()->for($championship)->played()->create(['team1_id' => $first, 'team2_id' => $third, 'goals1' => 10, 'goals2' => 0]);
        ChampionshipMatch::factory()->for($championship)->create(['team1_id' => $second, 'team2_id' => $third]);
        $otherChampionship = Championship::factory()->create();
        $otherChampionship->teams()->attach([$first, $second]);
        ChampionshipMatch::factory()->for($otherChampionship)->played()->create(['team1_id' => $first, 'team2_id' => $second, 'goals1' => 10, 'goals2' => 0]);

        $this->getJson('/api/v1/championships/'.$championship->id.'/standings')->assertOk()->assertExactJson(['data' => [
            ['rank' => 1, 'team' => ['id' => $second, 'name' => Team::findOrFail($second)->name], 'played' => 1, 'wins' => 1, 'losses' => 0, 'points' => 1, 'goals_for' => 10, 'goals_against' => 9],
            ['rank' => 2, 'team' => ['id' => $first, 'name' => Team::findOrFail($first)->name], 'played' => 2, 'wins' => 1, 'losses' => 1, 'points' => 1, 'goals_for' => 19, 'goals_against' => 10],
            ['rank' => 3, 'team' => ['id' => $third, 'name' => Team::findOrFail($third)->name], 'played' => 1, 'wins' => 0, 'losses' => 1, 'points' => 0, 'goals_for' => 0, 'goals_against' => 10],
        ]]);
    }

    #[Test]
    public function totals_combine_wins_losses_and_goals_from_both_match_positions(): void
    {
        $championship = $this->championshipWithTeams(5);
        [$first, $second, $third, $fourth, $fifth] = $championship->teams()->orderBy('teams.id')->pluck('teams.id')->all();
        foreach ([[$first, $third, 3, 10], [$second, $third, 10, 4], [$third, $fourth, 10, 6], [$third, $fifth, 7, 10]] as [$team1, $team2, $goals1, $goals2]) {
            ChampionshipMatch::factory()->for($championship)->played()->create([
                'team1_id' => $team1, 'team2_id' => $team2, 'goals1' => $goals1, 'goals2' => $goals2,
            ]);
        }
        $otherChampionship = Championship::factory()->create();
        $otherChampionship->teams()->attach([$first, $third, $fourth]);
        ChampionshipMatch::factory()->for($otherChampionship)->played()->create(['team1_id' => $first, 'team2_id' => $third, 'goals1' => 10, 'goals2' => 0]);
        ChampionshipMatch::factory()->for($otherChampionship)->played()->create(['team1_id' => $third, 'team2_id' => $fourth, 'goals1' => 0, 'goals2' => 10]);

        $response = $this->getJson('/api/v1/championships/'.$championship->id.'/standings')->assertOk();

        $this->assertSame([
            'rank' => 1, 'team' => ['id' => $third, 'name' => Team::findOrFail($third)->name],
            'played' => 4, 'wins' => 2, 'losses' => 2, 'points' => 2, 'goals_for' => 31, 'goals_against' => 29,
        ], $response->json('data.0'));
    }

    #[Test]
    #[TestWith([2])]
    #[TestWith([6])]
    public function totals_load_all_participants_in_one_query(int $teamCount): void
    {
        $championship = $this->championshipWithTeams($teamCount);

        $this->expectsDatabaseQueryCount(1);
        $totals = (new ChampionshipStandingsQuery)->totals($championship);

        $this->assertCount($teamCount, $totals);
    }

    #[Test]
    public function head_to_head_skips_the_database_without_positive_points_ties(): void
    {
        $championship = $this->championshipWithTeams(3);
        [$first, $second] = $championship->teams()->orderBy('teams.id')->pluck('teams.id')->all();
        ChampionshipMatch::factory()->for($championship)->played()->create(['team1_id' => $first, 'team2_id' => $second]);
        $query = new ChampionshipStandingsQuery;
        $totals = $query->totals($championship);

        $this->expectsDatabaseQueryCount(0);

        $this->assertSame([], $query->headToHead($championship, $totals));
    }

    #[Test]
    public function recording_a_result_immediately_updates_the_standings(): void
    {
        $match = ChampionshipMatch::factory()->create();
        $url = '/api/v1/championships/'.$match->championship_id.'/standings';
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.points', 0);

        $this->postJson('/api/v1/match-results', [
            'championship_id' => $match->championship_id,
            'team1_id' => $match->team2_id,
            'team2_id' => $match->team1_id,
            'result' => '10:0',
        ])->assertOk();

        $this->getJson($url)->assertOk()->assertJsonPath('data.0.team.id', $match->team2_id)
            ->assertJsonPath('data.0.played', 1)->assertJsonPath('data.0.wins', 1)->assertJsonPath('data.0.points', 1)
            ->assertJsonPath('data.1.team.id', $match->team1_id)->assertJsonPath('data.1.losses', 1)->assertJsonPath('data.1.points', 0);
    }

    #[Test]
    public function head_to_head_query_loads_only_outcomes_within_each_tied_points_group(): void
    {
        $championship = $this->championshipWithTeams(4);
        [$a, $b, $c, $d] = $championship->teams()->orderBy('teams.id')->pluck('teams.id')->all();
        foreach ([[$a, $b, 10, 2], [$a, $c, 10, 2], [$a, $d, 2, 10], [$b, $c, 10, 2], [$b, $d, 10, 2], [$c, $d, 10, 2]] as [$first, $second, $goals1, $goals2]) {
            ChampionshipMatch::factory()->for($championship)->played()->create([
                'team1_id' => $first, 'team2_id' => $second, 'goals1' => $goals1, 'goals2' => $goals2,
            ]);
        }
        $query = new ChampionshipStandingsQuery;
        $totals = $query->totals($championship);

        $this->assertSame([2, 2, 1, 1], array_column($totals, 'points'));
        $this->assertEqualsCanonicalizing([
            ['winner_id' => $a, 'loser_id' => $b], ['winner_id' => $c, 'loser_id' => $d],
        ], $query->headToHead($championship, $totals));

        $this->getJson('/api/v1/championships/'.$championship->id.'/standings')->assertOk()
            ->assertJsonPath('data.0.team.id', $a)->assertJsonPath('data.0.played', 3)
            ->assertJsonPath('data.0.wins', 2)->assertJsonPath('data.0.losses', 1)
            ->assertJsonPath('data.0.goals_for', 22)->assertJsonPath('data.0.goals_against', 14)
            ->assertJsonPath('data.1.team.id', $b)->assertJsonPath('data.2.team.id', $c)
            ->assertJsonPath('data.3.team.id', $d);
    }

    #[Test]
    public function head_to_head_excludes_pending_matches_and_results_from_other_championships(): void
    {
        $championship = $this->championshipWithTeams(4);
        [$first, $second, $third, $fourth] = $championship->teams()->orderBy('teams.id')->pluck('teams.id')->all();
        ChampionshipMatch::factory()->for($championship)->played()->create(['team1_id' => $first, 'team2_id' => $third]);
        ChampionshipMatch::factory()->for($championship)->played()->create(['team1_id' => $second, 'team2_id' => $fourth]);
        ChampionshipMatch::factory()->for($championship)->create(['team1_id' => $first, 'team2_id' => $second]);
        $otherChampionship = Championship::factory()->create();
        $otherChampionship->teams()->attach([$first, $second]);
        ChampionshipMatch::factory()->for($otherChampionship)->played()->create(['team1_id' => $first, 'team2_id' => $second, 'goals1' => 2, 'goals2' => 10]);
        $query = new ChampionshipStandingsQuery;

        $outcomes = $query->headToHead($championship, $query->totals($championship));

        $this->assertSame([], $outcomes);
    }

    #[Test]
    public function unknown_championships_return_not_found(): void
    {
        $this->getJson('/api/v1/championships/999999/standings')->assertNotFound();
    }

    private function championshipWithTeams(int $count): Championship
    {
        return Championship::factory()->hasAttached(Team::factory()->withPlayers()->count($count), [], 'teams')->create();
    }
}
