<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class ChampionshipApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function championships_are_listed_alphabetically_with_counts_and_pagination(): void
    {
        $match = ChampionshipMatch::factory()->create();
        $match->championship->update(['name' => 'A championship']);
        Championship::factory()->count(25)->sequence(fn (Sequence $sequence): array => ['name' => 'Championship '.$sequence->index])->create();

        $this->getJson('/api/v1/championships')->assertOk()->assertJsonCount(25, 'data')
            ->assertJsonPath('data.0.id', $match->championship_id)
            ->assertJsonPath('data.0.teams_count', 2)->assertJsonPath('data.0.matches_count', 1)
            ->assertJsonMissingPath('data.0.teams')->assertJsonMissingPath('data.0.matches')
            ->assertJsonPath('meta.total', 26);
        $this->getJson('/api/v1/championships?page=2')->assertOk()->assertJsonCount(1, 'data');
    }

    #[Test]
    public function an_empty_championship_list_is_returned_successfully(): void
    {
        $this->getJson('/api/v1/championships')->assertOk()->assertJsonPath('data', []);
    }

    #[Test]
    public function four_teams_generate_exactly_six_distinct_pending_fixtures(): void
    {
        [$a, $b, $c, $d] = Team::factory()->withPlayers()->count(4)->create()->pluck('id')->all();

        $response = $this->postJson('/api/v1/championships', ['name' => '  Őszi bajnokság  ', 'id' => 999999, 'teams' => [$a, $b]]);

        $response->assertCreated()->assertJsonPath('data.name', 'Őszi bajnokság')
            ->assertJsonPath('data.teams_count', 4)->assertJsonPath('data.matches_count', 6)
            ->assertJsonCount(4, 'data.teams')->assertJsonCount(6, 'data.matches');
        $id = $response->json('data.id');
        $this->assertNotSame(999999, $id);
        $championship = Championship::findOrFail($id);
        $this->assertEqualsCanonicalizing([$a, $b, $c, $d], $championship->teams->pluck('id')->all());
        $this->assertEqualsCanonicalizing(
            [[$a, $b], [$a, $c], [$a, $d], [$b, $c], [$b, $d], [$c, $d]],
            $championship->matches->map(fn (ChampionshipMatch $match): array => [$match->team1_id, $match->team2_id])->all(),
        );
        foreach ($response->json('data.matches') as $match) {
            $this->assertSame($id, $match['championship_id']);
            $this->assertNull($match['goals1']);
            $this->assertNull($match['goals2']);
            $this->assertNull($match['played_at']);
            $this->assertFalse($match['is_played']);
        }
        $this->assertDatabaseCount('championship_team', 4);
        $this->assertDatabaseCount('matches', 6);
    }

    #[Test]
    #[DataProvider('validTeamCounts')]
    public function fixture_generation_supports_different_team_counts(int $teamCount, int $matchCount): void
    {
        Team::factory()->withPlayers()->count($teamCount)->create();

        $this->postJson('/api/v1/championships', ['name' => 'Championship'])->assertCreated()
            ->assertJsonPath('data.teams_count', $teamCount)->assertJsonPath('data.matches_count', $matchCount);

        $this->assertDatabaseCount('matches', $matchCount);
        $this->assertDatabaseCount('championship_team', $teamCount);
    }

    /** @return array<string, array{int, int}> */
    public static function validTeamCounts(): array
    {
        return ['two teams' => [2, 1], 'three teams' => [3, 3], 'five teams' => [5, 10]];
    }

    #[Test]
    #[DataProvider('insufficientTeams')]
    public function fewer_than_two_teams_cannot_create_a_championship(int $teamCount): void
    {
        Team::factory()->withPlayers()->count($teamCount)->create();

        $this->postJson('/api/v1/championships', ['name' => 'Championship'])
            ->assertUnprocessable()->assertJsonValidationErrors('teams');

        $this->assertDatabaseCount('championships', 0);
        $this->assertDatabaseCount('championship_team', 0);
        $this->assertDatabaseCount('matches', 0);
    }

    /** @return array<string, array{int}> */
    public static function insufficientTeams(): array
    {
        return ['no teams' => [0], 'one team' => [1]];
    }

    #[Test]
    public function fixture_generation_failure_rolls_back_the_whole_championship(): void
    {
        Team::factory()->withPlayers()->count(3)->create();
        $createdMatches = 0;
        ChampionshipMatch::creating(function () use (&$createdMatches): void {
            if (++$createdMatches === 2) {
                throw new RuntimeException('Fixture creation failed.');
            }
        });
        $this->withoutExceptionHandling();

        try {
            $this->postJson('/api/v1/championships', ['name' => 'Championship']);
            $this->fail('Fixture generation must fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Fixture creation failed.', $exception->getMessage());
            $this->assertDatabaseCount('championships', 0);
            $this->assertDatabaseCount('championship_team', 0);
            $this->assertDatabaseCount('matches', 0);
        } finally {
            ChampionshipMatch::flushEventListeners();
        }
    }

    #[Test]
    public function championship_details_include_only_their_own_teams_and_matches_without_lazy_loading(): void
    {
        $match = ChampionshipMatch::factory()->played()->create();
        $pending = ChampionshipMatch::factory()->create();
        Model::preventLazyLoading();

        try {
            $this->getJson('/api/v1/championships/'.$match->championship_id)->assertOk()
                ->assertJsonCount(2, 'data.teams')->assertJsonCount(1, 'data.matches')
                ->assertJsonStructure(['data' => ['teams' => [['goalkeeper' => ['id', 'name'], 'striker' => ['id', 'name']]]]])
                ->assertJsonPath('data.matches.0.id', $match->id)
                ->assertJsonPath('data.matches.0.is_played', true)
                ->assertJsonPath('data.matches.0.goals1', 10)
                ->assertJsonPath('data.matches.0.goals2', 2)
                ->assertJsonPath('data.matches.0.played_at', $match->played_at->toDateString());
            $this->getJson('/api/v1/championships/'.$pending->championship_id)->assertOk()
                ->assertJsonPath('data.matches.0.is_played', false);
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    #[Test]
    #[DataProvider('updateMethods')]
    public function renaming_preserves_original_participants_fixtures_and_results(string $method): void
    {
        $match = ChampionshipMatch::factory()->played()->create();
        $championship = $match->championship;
        $participants = $championship->teams->pluck('id')->all();
        $laterTeam = Team::factory()->withPlayers()->create();

        $this->json($method, '/api/v1/championships/'.$championship->id, ['name' => 'Renamed championship', 'id' => 999999, 'teams' => [$laterTeam->id]])
            ->assertOk()->assertJsonPath('data.id', $championship->id)->assertJsonPath('data.name', 'Renamed championship')
            ->assertJsonPath('data.matches.0.id', $match->id)->assertJsonPath('data.matches.0.goals1', 10);

        $this->assertEqualsCanonicalizing($participants, $championship->fresh()->teams->pluck('id')->all());
        $this->assertDatabaseCount('matches', 1);
        $this->assertDatabaseMissing('championship_team', ['team_id' => $laterTeam->id]);
    }

    /** @return array<string, array{string}> */
    public static function updateMethods(): array
    {
        return ['put' => ['PUT'], 'patch' => ['PATCH']];
    }

    #[Test]
    public function a_championship_can_keep_its_own_name(): void
    {
        $championship = Championship::factory()->create();

        $this->putJson('/api/v1/championships/'.$championship->id, ['name' => $championship->name])->assertOk();
    }

    #[Test]
    #[DataProvider('invalidNames')]
    public function invalid_names_are_rejected_on_creation_and_update(mixed $name): void
    {
        Team::factory()->withPlayers()->count(2)->create();
        $championship = Championship::factory()->create();
        $originalName = $championship->name;

        $this->postJson('/api/v1/championships', ['name' => $name])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->patchJson('/api/v1/championships/'.$championship->id, ['name' => $name])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertSame($originalName, $championship->refresh()->name);
        $this->assertDatabaseCount('championships', 1);
        $this->assertDatabaseCount('matches', 0);
    }

    /** @return array<string, array{mixed}> */
    public static function invalidNames(): array
    {
        return ['null' => [null], 'empty' => [''], 'whitespace' => ['   '], 'number' => [123], 'array' => [['invalid']], 'too long' => [str_repeat('a', 256)]];
    }

    #[Test]
    public function missing_and_duplicate_names_are_rejected(): void
    {
        $existing = Championship::factory()->create();
        $championship = Championship::factory()->create();
        Team::factory()->withPlayers()->count(2)->create();

        foreach ([[], ['name' => $existing->name]] as $payload) {
            $this->postJson('/api/v1/championships', $payload)->assertUnprocessable()->assertJsonValidationErrors('name');
            $this->putJson('/api/v1/championships/'.$championship->id, $payload)->assertUnprocessable()->assertJsonValidationErrors('name');
        }
        $this->assertDatabaseCount('championships', 2);
        $this->assertDatabaseCount('matches', 0);
    }

    #[Test]
    public function a_championship_without_fixtures_can_be_deleted_without_deleting_teams(): void
    {
        $championship = Championship::factory()->create();
        $team = Team::factory()->withPlayers()->create();
        $championship->teams()->attach($team);

        $this->deleteJson('/api/v1/championships/'.$championship->id)->assertNoContent();

        $this->assertModelMissing($championship);
        $this->assertModelExists($team);
        $this->assertDatabaseMissing('championship_team', ['championship_id' => $championship->id]);
        $this->assertDatabaseCount('team_player', 2);
    }

    #[Test]
    #[DataProvider('fixtureStates')]
    public function a_championship_with_fixtures_cannot_be_deleted(bool $played): void
    {
        $factory = ChampionshipMatch::factory();
        $match = ($played ? $factory->played() : $factory)->create();

        $this->deleteJson('/api/v1/championships/'.$match->championship_id)->assertConflict()->assertExactJson([
            'message' => 'Championships with fixtures cannot be deleted.',
        ]);

        $this->assertModelExists($match);
        $this->assertModelExists($match->championship);
        $this->assertDatabaseCount('championship_team', 2);
    }

    /** @return array<string, array{bool}> */
    public static function fixtureStates(): array
    {
        return ['pending' => [false], 'played' => [true]];
    }

    #[Test]
    public function unknown_championships_return_not_found(): void
    {
        $this->getJson('/api/v1/championships/999999')->assertNotFound();
        $this->putJson('/api/v1/championships/999999', ['name' => 'Championship'])->assertNotFound();
        $this->deleteJson('/api/v1/championships/999999')->assertNotFound();
    }
}
