<?php

namespace Tests\Feature;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use App\Models\Player;
use App\Models\Team;
use App\Standings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TournamentTest extends TestCase
{
    use RefreshDatabase;

    private function championship(int $teams = 4): Championship
    {
        Team::factory()->withPlayers()->count($teams)->create();
        $response = $this->postJson('/api/championships', ['name' => 'Őszi bajnokság'])->assertCreated();

        return Championship::findOrFail($response->json('data.id'));
    }

    /** @return array<string, int|string> */
    private function resultPayload(ChampionshipMatch $game, string $score = '10:2'): array
    {
        return ['championship_id' => $game->championship_id, 'team1_id' => $game->team1_id, 'team2_id' => $game->team2_id, 'played_at' => '2026-11-10', 'score' => $score];
    }

    #[Test]
    public function players_have_trimmed_unique_names_and_can_be_edited_and_deleted(): void
    {
        $id = $this->postJson('/api/players', ['name' => '  Anna  '])->assertCreated()->assertJsonPath('data.name', 'Anna')->json('data.id');
        $this->postJson('/api/players', ['name' => 'Anna'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/players', ['name' => '   '])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/api/players/$id", ['name' => 'Anna'])->assertOk();
        $this->putJson("/api/players/$id", ['name' => 'Csilla'])->assertOk()->assertJsonPath('data.name', 'Csilla');
        $this->getJson('/api/players')->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/api/players/$id")->assertNoContent();
    }

    #[Test]
    public function team_players_must_exist_be_different_and_not_belong_to_another_team(): void
    {
        $players = Player::factory()->count(3)->create();
        $payload = ['name' => 'Villámok', 'goalkeeper_id' => $players[0]->id, 'striker_id' => $players[1]->id];
        $this->postJson('/api/teams', array_replace($payload, ['striker_id' => $players[0]->id]))->assertUnprocessable()->assertJsonValidationErrors('striker_id');
        $this->postJson('/api/teams', array_replace($payload, ['goalkeeper_id' => 99999]))->assertUnprocessable()->assertJsonValidationErrors('goalkeeper_id');
        $id = $this->postJson('/api/teams', $payload)->assertCreated()->json('data.id');
        $this->postJson('/api/teams', array_replace($payload, ['name' => 'Másik', 'goalkeeper_id' => $players[2]->id]))->assertUnprocessable()->assertJsonValidationErrors('striker_id');
        $this->putJson("/api/teams/$id", array_replace($payload, ['goalkeeper_id' => $players[2]->id]))->assertOk();
        $this->getJson('/api/players')->assertJsonFragment(['id' => $players[0]->id, 'name' => $players[0]->name, 'team_id' => null]);
        $this->deleteJson("/api/players/{$players[1]->id}")->assertUnprocessable();
        $this->deleteJson("/api/teams/$id")->assertNoContent();
        $this->deleteJson("/api/players/{$players[1]->id}")->assertNoContent();
    }

    #[Test]
    public function team_names_are_unique_and_membership_is_locked_after_participation(): void
    {
        $championship = $this->championship(2);
        $team = $championship->teams()->with('players')->firstOrFail();
        $players = $team->players;
        $payload = ['name' => 'Új név', 'goalkeeper_id' => $players[0]->id, 'striker_id' => $players[1]->id];
        $this->putJson("/api/teams/{$team->id}", $payload)->assertOk()->assertJsonPath('data.membership_locked', true);
        $this->postJson('/api/teams', $payload)->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/api/teams/{$team->id}", array_replace($payload, ['striker_id' => Player::factory()->create()->id]))->assertUnprocessable()->assertJsonValidationErrors('goalkeeper_id');
        $this->deleteJson("/api/teams/{$team->id}")->assertUnprocessable();
    }

    #[Test]
    public function championship_requires_two_teams(): void
    {
        $this->postJson('/api/championships', ['name' => 'Őszi'])->assertUnprocessable()->assertJsonValidationErrors('name');
        Team::factory()->withPlayers()->create();
        $this->postJson('/api/championships', ['name' => 'Őszi'])->assertUnprocessable();
        $this->assertDatabaseCount('championships', 0);
    }

    #[Test]
    public function four_teams_generate_six_unique_pending_matches_and_snapshot_participants(): void
    {
        $championship = $this->championship();
        $this->assertCount(4, $championship->teams);
        $this->assertCount(6, $championship->matches);
        $pairs = [];
        foreach ($championship->matches as $game) {
            $this->assertLessThan($game->team2_id, $game->team1_id);
            $this->assertNull($game->goals1);
            $this->assertNull($game->goals2);
            $this->assertNull($game->played_at);
            $pairs[] = "$game->team1_id:$game->team2_id";
        }
        $this->assertCount(6, array_unique($pairs));
        Team::factory()->withPlayers()->create();
        $this->putJson("/api/championships/{$championship->id}", ['name' => 'Téli'])->assertOk();
        $this->assertCount(4, $championship->fresh()->teams);
        $this->assertCount(6, $championship->fresh()->matches);
        $this->getJson("/api/championships/{$championship->id}")->assertOk()->assertJsonCount(4, 'data.standings')->assertJsonPath('data.championship.played_count', 0);
    }

    #[Test]
    public function pending_championship_can_be_deleted_but_played_championship_cannot(): void
    {
        $championship = $this->championship(2);
        $this->deleteJson("/api/championships/{$championship->id}")->assertNoContent();
        $this->assertDatabaseCount('matches', 0);
        $this->assertDatabaseCount('championship_team', 0);
        $championship = Championship::factory()->create();
        $teams = Team::all();
        $championship->teams()->attach($teams->modelKeys());
        $game = $championship->matches()->create(['team1_id' => $teams[0]->id, 'team2_id' => $teams[1]->id]);
        $this->postJson('/api/results', $this->resultPayload($game))->assertOk();
        $this->deleteJson("/api/championships/{$championship->id}")->assertUnprocessable();
        $this->assertDatabaseHas('matches', ['id' => $game->id, 'goals1' => 10]);
    }

    #[Test]
    #[DataProvider('invalidScores')]
    public function invalid_results_are_rejected_without_changing_the_match(string $score): void
    {
        $game = $this->championship(2)->matches()->firstOrFail();
        $this->postJson('/api/results', $this->resultPayload($game, $score))->assertUnprocessable()->assertJsonValidationErrors('score');
        $this->assertNull($game->fresh()->goals1);
    }

    /** @return array<string, array{string}> */
    public static function invalidScores(): array
    {
        return [
            'draw' => ['10:10'], 'zero draw' => ['0:0'], 'below winning score' => ['9:2'],
            'dash separator' => ['10-2'], 'negative' => ['-1:2'], 'decimal' => ['1.5:2'],
            'missing second' => ['10:'], 'missing first' => [':2'], 'extra separator' => ['10:2:1'],
            'overflow' => ['65536:1'], 'long score' => ['100000:0'], 'spaces' => ['10 : 2'],
            'over winning score' => ['11:10'],
        ];
    }

    #[Test]
    public function invalid_result_dates_and_references_are_rejected(): void
    {
        $game = $this->championship(2)->matches()->firstOrFail();
        $this->postJson('/api/results', array_replace($this->resultPayload($game), ['played_at' => '2026-02-30']))->assertUnprocessable()->assertJsonValidationErrors('played_at');
        $this->postJson('/api/results', array_replace($this->resultPayload($game), ['team2_id' => $game->team1_id]))->assertUnprocessable()->assertJsonValidationErrors('team2_id');
        $this->postJson('/api/results', array_replace($this->resultPayload($game), ['championship_id' => 99999]))->assertUnprocessable()->assertJsonValidationErrors('championship_id');
        $this->assertNull($game->fresh()->goals1);
    }

    #[Test]
    public function reversed_results_are_mapped_and_duplicate_submissions_rejected(): void
    {
        $game = $this->championship(2)->matches()->firstOrFail();
        $payload = array_replace($this->resultPayload($game, '0:10'), ['team1_id' => $game->team2_id, 'team2_id' => $game->team1_id]);
        $this->postJson('/api/results', $payload)->assertOk()->assertJsonPath('data.goals1', 10)->assertJsonPath('data.goals2', 0)->assertJsonPath('data.winner_id', $game->team1_id)->assertJsonPath('data.crawler_id', $game->team2_id);
        $this->postJson('/api/results', $payload)->assertUnprocessable()->assertJsonValidationErrors('score');
        $this->postJson('/api/results', $this->resultPayload($game))->assertUnprocessable();
        $this->assertDatabaseCount('matches', 1);
        $this->assertSame(10, $game->fresh()->goals1);
    }

    #[Test]
    public function unscheduled_pair_is_rejected_even_when_both_teams_exist(): void
    {
        $game = $this->championship(2)->matches()->firstOrFail();
        $outsider = Team::factory()->withPlayers()->create();
        $this->postJson('/api/results', array_replace($this->resultPayload($game), ['team2_id' => $outsider->id]))->assertUnprocessable()->assertJsonValidationErrors('team2_id');
        $this->postJson('/api/results', array_replace($this->resultPayload($game), ['team2_id' => 999999]))->assertUnprocessable();
    }

    #[Test]
    public function corrections_update_standings_and_crawlers_and_cannot_target_another_fixture(): void
    {
        $championship = $this->championship(3);
        $game = $championship->matches()->firstOrFail();
        $other = $championship->matches()->where('id', '!=', $game->id)->firstOrFail();
        $this->putJson("/api/results/{$game->id}", $this->resultPayload($game))->assertUnprocessable();
        $this->postJson('/api/results', $this->resultPayload($game, '10:0'))->assertOk();
        $this->getJson('/api/crawlers')->assertJsonPath('data.0.team_id', $game->team2_id)->assertJsonPath('data.0.count', 1);
        $this->putJson("/api/results/{$other->id}", $this->resultPayload($game, '2:10'))->assertUnprocessable();
        $this->putJson("/api/results/{$game->id}", $this->resultPayload($game, '2:10'))->assertOk();
        $detail = $this->getJson("/api/championships/{$championship->id}")->assertOk();
        $detail->assertJsonPath('data.standings.0.team_id', $game->team2_id)->assertJsonPath('data.standings.0.points', 1);
        foreach ($detail->json('data.crawlers') as $row) {
            $this->assertSame(0, $row['count']);
        }
    }

    #[Test]
    public function matches_are_sorted_by_date_and_today_uses_budapest_time(): void
    {
        $championship = $this->championship(3);
        $games = $championship->matches;
        $this->postJson('/api/results', array_replace($this->resultPayload($games[0]), ['played_at' => '2026-11-12']))->assertOk();
        $this->postJson('/api/results', $this->resultPayload($games[1]))->assertOk();
        $this->travelTo(new \DateTimeImmutable('2026-12-07 23:30:00 UTC'));
        $response = $this->getJson("/api/championships/{$championship->id}")->assertOk()->assertJsonPath('data.today', '2026-12-08');
        $dates = array_column(array_filter($response->json('data.games'), fn (array $g): bool => $g['played_at'] !== null), 'played_at');
        $this->assertSame(['2026-11-10', '2026-11-12'], $dates);
    }

    #[Test]
    public function head_to_head_beats_goal_difference_for_two_tied_teams(): void
    {
        $championship = $this->championship(4);
        $teams = $championship->teams()->orderBy('id')->get();
        $this->play($championship, $teams[0], $teams[1], 10, 9);
        $this->play($championship, $teams[1], $teams[2], 10, 0);
        $rows = (new Standings)->table($championship);
        $this->assertSame($teams[0]->id, $rows[0]['team_id']);
        $this->assertSame($teams[1]->id, $rows[1]['team_id']);
        $this->assertSame(1, $rows[0]['points']);
        $this->assertSame(1, $rows[1]['points']);
        $unplayed = array_values(array_filter($rows, fn (array $row): bool => $row['team_id'] === $teams[3]->id));
        $this->assertSame(0, $unplayed[0]['played']);
    }

    #[Test]
    public function multi_team_ties_use_mini_table_before_overall_goal_difference(): void
    {
        $championship = $this->championship(5);
        $t = $championship->teams()->orderBy('id')->get();
        $this->play($championship, $t[0], $t[1], 10, 9);
        $this->play($championship, $t[0], $t[2], 10, 9);
        $this->play($championship, $t[1], $t[2], 10, 9);
        $this->play($championship, $t[1], $t[3], 10, 0);
        $this->play($championship, $t[2], $t[3], 10, 0);
        $this->play($championship, $t[2], $t[4], 10, 0);
        $rows = (new Standings)->table($championship);
        $this->assertSame([$t[0]->id, $t[1]->id, $t[2]->id], array_column(array_slice($rows, 0, 3), 'team_id'));
    }

    #[Test]
    public function unplayed_head_to_head_uses_goal_difference_then_goals_and_name(): void
    {
        $championship = $this->championship(5);
        $t = $championship->teams()->orderBy('id')->get();
        $this->play($championship, $t[0], $t[3], 10, 8);
        $this->play($championship, $t[1], $t[3], 10, 7);
        $this->play($championship, $t[2], $t[3], 10, 0);
        $rows = (new Standings)->table($championship);
        $this->assertSame([$t[2]->id, $t[1]->id, $t[0]->id], array_column(array_slice($rows, 0, 3), 'team_id'));
        $this->getJson("/api/championships/{$championship->id}/standings")->assertOk()->assertJsonPath('data.0.team_id', $t[2]->id);
        $this->getJson("/api/championships/{$championship->id}/matches")->assertOk()->assertJsonCount(10, 'data');
    }

    #[Test]
    public function circular_ties_fall_back_to_goal_difference_and_name(): void
    {
        $championship = $this->championship(3);
        $teams = $championship->teams()->orderBy('id')->get();
        foreach (['Alfa', 'Béta', 'Gamma'] as $index => $name) {
            $teams[$index]->update(['name' => $name]);
        }
        $this->play($championship, $teams[0], $teams[1], 10, 9);
        $this->play($championship, $teams[1], $teams[2], 10, 9);
        $this->play($championship, $teams[0], $teams[2], 9, 10);
        $rows = (new Standings)->table($championship);
        $this->assertSame(['Alfa', 'Béta', 'Gamma'], array_column($rows, 'name'));
        $this->assertSame([1, 1, 1], array_column($rows, 'points'));
        $this->assertSame([0, 0, 0], array_column($rows, 'goal_difference'));
    }

    #[Test]
    #[DataProvider('malformedResultFields')]
    public function malformed_result_field_types_return_validation_errors(string $field): void
    {
        $game = $this->championship(2)->matches()->firstOrFail();
        $this->postJson('/api/results', array_replace($this->resultPayload($game), [$field => ['bad']]))->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    /** @return array<string, array{string}> */
    public static function malformedResultFields(): array
    {
        return ['score' => ['score'], 'date' => ['played_at'], 'team' => ['team1_id'], 'championship' => ['championship_id']];
    }

    #[Test]
    public function malformed_entity_field_types_return_validation_errors(): void
    {
        $this->postJson('/api/players', ['name' => ['Anna']])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/teams', ['name' => 'Teszt', 'goalkeeper_id' => [], 'striker_id' => []])->assertUnprocessable();
    }

    #[Test]
    public function all_time_crawlers_include_multiple_championships_and_seed_is_repeatable(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('players', 8);
        $this->assertDatabaseCount('teams', 4);
        $one = $this->postJson('/api/championships', ['name' => 'Első'])->assertCreated()->json('data.id');
        $two = $this->postJson('/api/championships', ['name' => 'Második'])->assertCreated()->json('data.id');
        $first = Championship::findOrFail($one)->matches()->firstOrFail();
        $second = Championship::findOrFail($two)->matches()->where('team1_id', $first->team1_id)->where('team2_id', $first->team2_id)->firstOrFail();
        $this->postJson('/api/results', $this->resultPayload($first, '0:10'))->assertOk();
        $this->postJson('/api/results', $this->resultPayload($second, '0:10'))->assertOk();
        $this->seed(DatabaseSeeder::class);
        $this->getJson('/api/crawlers')->assertOk()->assertJsonPath('data.0.count', 2)->assertJsonPath('data.0.team_id', $first->team1_id);
        $this->getJson("/api/championships/$one")->assertJsonPath('data.crawlers.0.count', 1);
        $this->assertSame(0, $first->fresh()->goals1);
    }

    #[Test]
    public function database_prevents_a_player_from_joining_two_teams(): void
    {
        $teams = Team::factory()->withPlayers()->count(2)->create();
        $player = $teams[0]->players()->firstOrFail();
        $this->expectException(QueryException::class);
        $teams[1]->players()->attach($player->id, ['role' => 'goalkeeper']);
    }

    #[Test]
    public function database_rejects_reversed_fixture(): void
    {
        $game = $this->championship(2)->matches()->firstOrFail();
        $this->expectException(QueryException::class);
        ChampionshipMatch::create(['championship_id' => $game->championship_id, 'team1_id' => $game->team2_id, 'team2_id' => $game->team1_id]);
    }

    private function play(Championship $championship, Team $first, Team $second, int $goals1, int $goals2): void
    {
        $game = $championship->matches()->where('team1_id', min($first->id, $second->id))->where('team2_id', max($first->id, $second->id))->firstOrFail();
        $this->postJson('/api/results', array_replace($this->resultPayload($game, "$goals1:$goals2"), ['team1_id' => $first->id, 'team2_id' => $second->id]))->assertOk();
    }
}
