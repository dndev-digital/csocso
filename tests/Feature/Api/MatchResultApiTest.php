<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MatchResultApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function recording_a_result_updates_the_fixture_and_defaults_to_today(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-03 00:30:00', 'Europe/Budapest'));
        $match = ChampionshipMatch::factory()->create();

        $this->postJson('/api/v1/match-results', [...$this->payload($match), 'id' => 999999, 'goals1' => 0])
            ->assertOk()->assertJsonPath('data.id', $match->id)
            ->assertJsonPath('data.goals1', 10)->assertJsonPath('data.goals2', 2)
            ->assertJsonPath('data.played_at', '2026-12-03')->assertJsonPath('data.is_played', true)
            ->assertJsonPath('data.winner_team_id', $match->team1_id)->assertJsonPath('data.crawling_team_id', null);

        $this->assertDatabaseCount('matches', 1);
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'goals1' => 10, 'goals2' => 2, 'played_at' => '2026-12-03']);
    }

    #[Test]
    #[DataProvider('winningScores')]
    public function either_team_can_win_with_exactly_ten_goals(string $result, int $goals1, int $goals2): void
    {
        $match = ChampionshipMatch::factory()->create();

        $this->postJson('/api/v1/match-results', [...$this->payload($match), 'result' => $result, 'played_at' => '2026-11-10'])
            ->assertOk()->assertJsonPath('data.goals1', $goals1)->assertJsonPath('data.goals2', $goals2)
            ->assertJsonPath('data.played_at', '2026-11-10')
            ->assertJsonPath('data.winner_team_id', $goals1 === 10 ? $match->team1_id : $match->team2_id)
            ->assertJsonPath('data.crawling_team_id', $goals1 === 0 ? $match->team1_id : ($goals2 === 0 ? $match->team2_id : null));
    }

    /** @return array<string, array{string, int, int}> */
    public static function winningScores(): array
    {
        return ['first shutout' => ['10:0', 10, 0], 'second shutout' => ['0:10', 0, 10], 'first close win' => ['10:9', 10, 9], 'second close win' => ['9:10', 9, 10]];
    }

    #[Test]
    public function reversed_team_order_maps_scores_winner_and_crawling_team_correctly(): void
    {
        $match = ChampionshipMatch::factory()->create();

        $this->postJson('/api/v1/match-results', [
            ...$this->payload($match), 'team1_id' => $match->team2_id, 'team2_id' => $match->team1_id, 'result' => '10:0',
        ])->assertOk()->assertJsonPath('data.team1_id', $match->team1_id)
            ->assertJsonPath('data.team2_id', $match->team2_id)->assertJsonPath('data.goals1', 0)->assertJsonPath('data.goals2', 10)
            ->assertJsonPath('data.winner_team_id', $match->team2_id)->assertJsonPath('data.crawling_team_id', $match->team1_id);

        $this->assertDatabaseCount('matches', 1);
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'goals1' => 0, 'goals2' => 10]);
    }

    #[Test]
    #[DataProvider('invalidResults')]
    public function invalid_results_leave_the_fixture_pending(mixed $result): void
    {
        $match = ChampionshipMatch::factory()->create();

        $this->postJson('/api/v1/match-results', [...$this->payload($match), 'result' => $result])
            ->assertUnprocessable()->assertJsonValidationErrors('result');

        $this->assertDatabaseHas('matches', ['id' => $match->id, 'goals1' => null, 'goals2' => null, 'played_at' => null]);
    }

    /** @return array<string, array{mixed}> */
    public static function invalidResults(): array
    {
        return [
            'null' => [null], 'empty' => [''], 'number' => [10], 'array' => [['10:2']],
            'dash' => ['10-2'], 'missing score' => ['10:'], 'extra score' => ['10:2:1'],
            'decimal' => ['10:2.5'], 'negative' => ['10:-1'], 'internal whitespace' => ['10 : 2'],
            'zero draw' => ['0:0'], 'draw below ten' => ['5:5'], 'draw at ten' => ['10:10'],
            'first above ten' => ['11:10'], 'second above ten' => ['10:11'],
            'first below ten' => ['9:8'], 'second below ten' => ['0:1'],
            'huge number' => [str_repeat('9', 40).':0'],
        ];
    }

    #[Test]
    #[DataProvider('invalidFields')]
    public function invalid_references_and_dates_are_rejected(string $field, mixed $value): void
    {
        $match = ChampionshipMatch::factory()->create();

        $this->postJson('/api/v1/match-results', [...$this->payload($match), $field => $value])
            ->assertUnprocessable()->assertJsonValidationErrors($field);

        $this->assertNull($match->refresh()->played_at);
    }

    /** @return array<string, array{string, mixed}> */
    public static function invalidFields(): array
    {
        return [
            'missing championship' => ['championship_id', null], 'unknown championship' => ['championship_id', 999999],
            'missing first team' => ['team1_id', null], 'unknown first team' => ['team1_id', 999999],
            'missing second team' => ['team2_id', null], 'unknown second team' => ['team2_id', 999999],
            'null date' => ['played_at', null], 'invalid date' => ['played_at', '2026-02-30'],
            'wrong date format' => ['played_at', '03/12/2026'],
        ];
    }

    #[Test]
    public function a_team_cannot_play_itself(): void
    {
        $match = ChampionshipMatch::factory()->create();

        $this->postJson('/api/v1/match-results', [...$this->payload($match), 'team2_id' => $match->team1_id])
            ->assertUnprocessable()->assertJsonValidationErrors('team2_id');
    }

    #[Test]
    public function a_result_cannot_create_a_fixture_that_was_not_scheduled(): void
    {
        $match = ChampionshipMatch::factory()->create();
        $payload = $this->payload($match);
        $match->delete();

        $this->postJson('/api/v1/match-results', $payload)->assertUnprocessable()->assertJsonValidationErrors('team2_id');

        $this->assertDatabaseCount('matches', 0);
    }

    #[Test]
    public function a_pairing_in_another_championship_is_not_accepted(): void
    {
        $match = ChampionshipMatch::factory()->create();
        $otherChampionship = Championship::factory()->create();
        $otherChampionship->teams()->attach([$match->team1_id, $match->team2_id]);

        $this->postJson('/api/v1/match-results', [...$this->payload($match), 'championship_id' => $otherChampionship->id])
            ->assertUnprocessable()->assertJsonValidationErrors('team2_id');

        $this->assertNull($match->refresh()->played_at);
    }

    #[Test]
    public function a_played_pairing_cannot_be_recorded_again_in_either_order(): void
    {
        $match = ChampionshipMatch::factory()->played()->create();
        $payload = [...$this->payload($match), 'result' => '10:0', 'played_at' => '2026-11-10'];

        $this->postJson('/api/v1/match-results', $payload)->assertUnprocessable()->assertJsonValidationErrors('result');
        $this->postJson('/api/v1/match-results', [...$payload, 'team1_id' => $match->team2_id, 'team2_id' => $match->team1_id])
            ->assertUnprocessable()->assertJsonValidationErrors('result');

        $this->assertDatabaseCount('matches', 1);
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'goals1' => 10, 'goals2' => 2, 'played_at' => $match->played_at?->toDateString()]);
    }

    #[Test]
    public function pending_matches_have_no_winner_or_crawling_team(): void
    {
        $match = ChampionshipMatch::factory()->create();

        $this->getJson('/api/v1/championships/'.$match->championship_id)->assertOk()
            ->assertJsonPath('data.matches.0.is_played', false)->assertJsonPath('data.matches.0.winner_team_id', null)
            ->assertJsonPath('data.matches.0.crawling_team_id', null);
    }

    /** @return array{championship_id: int, team1_id: int, team2_id: int, result: string} */
    private function payload(ChampionshipMatch $match): array
    {
        return ['championship_id' => $match->championship_id, 'team1_id' => $match->team1_id, 'team2_id' => $match->team2_id, 'result' => '10:2'];
    }
}
