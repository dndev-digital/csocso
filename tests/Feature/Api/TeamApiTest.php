<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use App\Models\Player;
use App\Models\Team;
use App\PlayerRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TeamApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function teams_are_listed_alphabetically_with_their_players_and_pagination(): void
    {
        Team::factory()->withPlayers()->create(['name' => 'Z Team']);
        $team = Team::factory()->withPlayers()->create(['name' => 'A Team']);
        Team::factory()->withPlayers()->count(24)->create();

        $this->getJson('/api/v1/teams')->assertOk()->assertJsonCount(25, 'data')
            ->assertJsonPath('data.0.id', $team->id)
            ->assertJsonPath('data.0.goalkeeper.id', $this->playerId($team, PlayerRole::Goalkeeper))
            ->assertJsonPath('data.0.striker.id', $this->playerId($team, PlayerRole::Striker))
            ->assertJsonPath('meta.total', 26);
        $this->getJson('/api/v1/teams?page=2')->assertOk()->assertJsonCount(1, 'data');
    }

    #[Test]
    public function an_empty_team_list_is_returned_successfully(): void
    {
        $this->getJson('/api/v1/teams')->assertOk()->assertJsonPath('data', []);
    }

    #[Test]
    public function a_team_can_be_created_with_two_distinct_players(): void
    {
        $payload = $this->payload();

        $response = $this->postJson('/api/v1/teams', [...$payload, 'id' => 999999]);

        $response->assertCreated()->assertJsonPath('data.name', $payload['name'])
            ->assertJsonPath('data.goalkeeper.id', $payload['goalkeeper_id'])
            ->assertJsonPath('data.striker.id', $payload['striker_id']);
        $this->assertNotSame(999999, $response->json('data.id'));
        $this->assertRoster($response->json('data.id'), $payload);
    }

    #[Test]
    public function a_team_can_be_retrieved_with_its_players(): void
    {
        $team = Team::factory()->withPlayers()->create();

        $this->getJson('/api/v1/teams/'.$team->id)->assertOk()->assertJsonPath('data.id', $team->id)
            ->assertJsonPath('data.name', $team->name)
            ->assertJsonPath('data.goalkeeper.id', $this->playerId($team, PlayerRole::Goalkeeper))
            ->assertJsonPath('data.striker.id', $this->playerId($team, PlayerRole::Striker));
    }

    #[Test]
    #[DataProvider('updateMethods')]
    public function a_team_can_be_renamed_and_its_players_replaced(string $method): void
    {
        $team = Team::factory()->withPlayers()->create();
        $oldPlayers = $team->players->pluck('id');
        $payload = $this->payload();

        $this->json($method, '/api/v1/teams/'.$team->id, [...$payload, 'id' => 999999])
            ->assertOk()->assertJsonPath('data.id', $team->id)->assertJsonPath('data.name', $payload['name'])
            ->assertJsonPath('data.goalkeeper.id', $payload['goalkeeper_id']);

        $this->assertRoster($team->id, $payload);
        $this->assertCount(2, $team->fresh()->players);
        foreach ($oldPlayers as $id) {
            $this->assertDatabaseMissing('team_player', ['player_id' => $id]);
            $this->assertDatabaseHas('players', ['id' => $id]);
        }
    }

    /** @return array<string, array{string}> */
    public static function updateMethods(): array
    {
        return ['put' => ['PUT'], 'patch' => ['PATCH']];
    }

    #[Test]
    public function a_team_can_keep_its_name_and_players_and_swap_their_roles(): void
    {
        $team = Team::factory()->withPlayers()->create();
        $payload = ['name' => $team->name, 'goalkeeper_id' => $this->playerId($team, PlayerRole::Goalkeeper), 'striker_id' => $this->playerId($team, PlayerRole::Striker)];

        $this->putJson('/api/v1/teams/'.$team->id, $payload)->assertOk();
        $swapped = [...$payload, 'goalkeeper_id' => $payload['striker_id'], 'striker_id' => $payload['goalkeeper_id']];
        $this->patchJson('/api/v1/teams/'.$team->id, $swapped)->assertOk()
            ->assertJsonPath('data.goalkeeper.id', $swapped['goalkeeper_id'])
            ->assertJsonPath('data.striker.id', $swapped['striker_id']);
        $this->assertRoster($team->id, $swapped);
    }

    #[Test]
    #[DataProvider('invalidFields')]
    public function invalid_team_data_is_rejected_without_changing_the_existing_roster(string $field, mixed $value): void
    {
        $team = Team::factory()->withPlayers()->create();
        $originalName = $team->name;
        $originalGoalkeeper = $this->playerId($team, PlayerRole::Goalkeeper);
        $payload = [...$this->payload(), $field => $value];

        $this->postJson('/api/v1/teams', $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->patchJson('/api/v1/teams/'.$team->id, $payload)->assertUnprocessable()->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('teams', 1);
        $this->assertSame($originalName, $team->refresh()->name);
        $this->assertSame($originalGoalkeeper, $this->playerId($team, PlayerRole::Goalkeeper));
        $this->assertDatabaseCount('team_player', 2);
    }

    /** @return array<string, array{string, mixed}> */
    public static function invalidFields(): array
    {
        return [
            'missing name' => ['name', null],
            'blank name' => ['name', '   '],
            'nonstring name' => ['name', ['invalid']],
            'long name' => ['name', str_repeat('a', 256)],
            'missing goalkeeper' => ['goalkeeper_id', null],
            'unknown goalkeeper' => ['goalkeeper_id', 999999],
            'noninteger goalkeeper' => ['goalkeeper_id', 'invalid'],
            'missing striker' => ['striker_id', null],
            'unknown striker' => ['striker_id', 999999],
            'noninteger striker' => ['striker_id', 1.5],
        ];
    }

    #[Test]
    public function a_player_cannot_fill_both_roles(): void
    {
        $payload = $this->payload();
        $payload['striker_id'] = $payload['goalkeeper_id'];
        $team = Team::factory()->withPlayers()->create();

        $this->postJson('/api/v1/teams', $payload)->assertUnprocessable()->assertJsonValidationErrors('striker_id');
        $this->putJson('/api/v1/teams/'.$team->id, $payload)->assertUnprocessable()->assertJsonValidationErrors('striker_id');
        $this->assertDatabaseCount('team_player', 2);
    }

    #[Test]
    public function duplicate_team_names_are_rejected(): void
    {
        $existing = Team::factory()->withPlayers()->create();
        $team = Team::factory()->withPlayers()->create();
        $payload = [...$this->payload(), 'name' => $existing->name];

        $this->postJson('/api/v1/teams', $payload)->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson('/api/v1/teams/'.$team->id, $payload)->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseCount('teams', 2);
    }

    #[Test]
    public function players_already_assigned_to_another_team_are_rejected_in_either_role(): void
    {
        $existing = Team::factory()->withPlayers()->create();
        $team = Team::factory()->withPlayers()->create();
        foreach (['goalkeeper_id', 'striker_id'] as $field) {
            $payload = [...$this->payload(), $field => $this->playerId($existing, PlayerRole::Goalkeeper)];
            $this->postJson('/api/v1/teams', $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
            $this->putJson('/api/v1/teams/'.$team->id, $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertDatabaseCount('team_player', 4);
        $this->assertDatabaseCount('teams', 2);
    }

    #[Test]
    public function deleting_an_unreferenced_team_frees_its_players(): void
    {
        $team = Team::factory()->withPlayers()->create();
        $players = $team->players;

        $this->deleteJson('/api/v1/teams/'.$team->id)->assertNoContent();

        $this->assertModelMissing($team);
        foreach ($players as $player) {
            $this->assertModelExists($player);
            $this->assertDatabaseMissing('team_player', ['player_id' => $player->id]);
        }
    }

    #[Test]
    public function a_team_participating_in_a_championship_cannot_be_deleted(): void
    {
        $team = Team::factory()->withPlayers()->create();
        $championship = Championship::factory()->create();
        $team->championships()->attach($championship);

        $this->deleteJson('/api/v1/teams/'.$team->id)->assertConflict();

        $this->assertModelExists($team);
        $this->assertDatabaseCount('team_player', 2);
        $this->assertDatabaseHas('championship_team', ['team_id' => $team->id, 'championship_id' => $championship->id]);
    }

    #[Test]
    public function a_team_with_a_match_cannot_be_deleted(): void
    {
        $match = ChampionshipMatch::factory()->create();

        $this->deleteJson('/api/v1/teams/'.$match->team1_id)->assertConflict();

        $this->assertModelExists($match);
        $this->assertModelExists($match->team1);
    }

    #[Test]
    public function unknown_teams_return_not_found(): void
    {
        $this->getJson('/api/v1/teams/999999')->assertNotFound();
        $this->putJson('/api/v1/teams/999999', $this->payload())->assertNotFound();
        $this->deleteJson('/api/v1/teams/999999')->assertNotFound();
    }

    /** @return array{name: string, goalkeeper_id: int, striker_id: int} */
    private function payload(): array
    {
        return ['name' => 'New Team', 'goalkeeper_id' => Player::factory()->create()->id, 'striker_id' => Player::factory()->create()->id];
    }

    private function playerId(Team $team, PlayerRole $role): int
    {
        return $team->players()->wherePivot('role', $role->value)->sole()->id;
    }

    /** @param array{name: string, goalkeeper_id: int, striker_id: int} $payload */
    private function assertRoster(int $teamId, array $payload): void
    {
        $this->assertDatabaseHas('teams', ['id' => $teamId, 'name' => $payload['name']]);
        $this->assertDatabaseHas('team_player', ['team_id' => $teamId, 'player_id' => $payload['goalkeeper_id'], 'role' => PlayerRole::Goalkeeper->value]);
        $this->assertDatabaseHas('team_player', ['team_id' => $teamId, 'player_id' => $payload['striker_id'], 'role' => PlayerRole::Striker->value]);
    }
}
