<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Player;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PlayerApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function players_are_listed_alphabetically_with_pagination(): void
    {
        Player::factory()->create(['name' => 'Zoltán']);
        $firstPlayer = Player::factory()->create(['name' => 'Anna']);
        Player::factory()->count(24)->sequence(static fn (Sequence $sequence): array => ['name' => 'Player '.$sequence->index])->create();

        $this->getJson('/api/v1/players')
            ->assertOk()
            ->assertJsonCount(25, 'data')
            ->assertJsonPath('data.0', ['id' => $firstPlayer->id, 'name' => 'Anna'])
            ->assertJsonPath('meta.total', 26)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/v1/players?page=2')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Zoltán');
    }

    #[Test]
    public function an_empty_player_list_is_returned_successfully(): void
    {
        $this->getJson('/api/v1/players')->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);
    }

    #[Test]
    public function a_player_can_be_created_with_only_validated_attributes(): void
    {
        $response = $this->postJson('/api/v1/players', ['name' => '  Kovács Anna  ', 'id' => 999999]);

        $response->assertCreated()->assertJsonPath('data.name', 'Kovács Anna');
        $this->assertNotSame(999999, $response->json('data.id'));
        $this->assertDatabaseHas('players', ['id' => $response->json('data.id'), 'name' => 'Kovács Anna']);
    }

    #[Test]
    public function an_existing_player_can_be_retrieved(): void
    {
        $player = Player::factory()->create();

        $this->getJson('/api/v1/players/'.$player->id)->assertOk()->assertExactJson([
            'data' => ['id' => $player->id, 'name' => $player->name],
        ]);
    }

    #[Test]
    #[DataProvider('updateMethods')]
    public function a_player_can_be_renamed_without_changing_their_id(string $method): void
    {
        $player = Player::factory()->create();

        $this->json($method, '/api/v1/players/'.$player->id, ['name' => 'Updated Player', 'id' => 999999])
            ->assertOk()->assertExactJson(['data' => ['id' => $player->id, 'name' => 'Updated Player']]);

        $this->assertDatabaseHas('players', ['id' => $player->id, 'name' => 'Updated Player']);
    }

    /** @return array<string, array{string}> */
    public static function updateMethods(): array
    {
        return ['put' => ['PUT'], 'patch' => ['PATCH']];
    }

    #[Test]
    public function a_player_can_keep_their_own_name_on_update(): void
    {
        $player = Player::factory()->create();

        $this->putJson('/api/v1/players/'.$player->id, ['name' => $player->name])->assertOk();
    }

    #[Test]
    #[DataProvider('invalidNames')]
    public function invalid_names_are_rejected_on_creation_and_update(mixed $name): void
    {
        $player = Player::factory()->create();
        $originalName = $player->name;

        $this->postJson('/api/v1/players', ['name' => $name])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->patchJson('/api/v1/players/'.$player->id, ['name' => $name])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('players', 1);
        $this->assertSame($originalName, $player->refresh()->name);
    }

    /** @return array<string, array{mixed}> */
    public static function invalidNames(): array
    {
        return [
            'null' => [null],
            'empty' => [''],
            'whitespace' => ['   '],
            'number' => [123],
            'array' => [['Anna']],
            'too long' => [str_repeat('a', 256)],
        ];
    }

    #[Test]
    public function missing_names_are_rejected(): void
    {
        $player = Player::factory()->create();

        $this->postJson('/api/v1/players', [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson('/api/v1/players/'.$player->id, [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseCount('players', 1);
    }

    #[Test]
    public function duplicate_names_are_rejected_on_creation_and_update(): void
    {
        $existingPlayer = Player::factory()->create();
        $otherPlayer = Player::factory()->create();
        $originalName = $otherPlayer->name;

        $this->postJson('/api/v1/players', ['name' => $existingPlayer->name])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->patchJson('/api/v1/players/'.$otherPlayer->id, ['name' => $existingPlayer->name])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('players', 2);
        $this->assertSame($originalName, $otherPlayer->refresh()->name);
    }

    #[Test]
    public function an_unassigned_player_can_be_deleted(): void
    {
        $player = Player::factory()->create();

        $this->deleteJson('/api/v1/players/'.$player->id)->assertNoContent();

        $this->assertModelMissing($player);
    }

    #[Test]
    public function a_player_assigned_to_a_team_cannot_be_deleted(): void
    {
        $team = Team::factory()->withPlayers()->create();
        $player = $team->players()->firstOrFail();

        $this->deleteJson('/api/v1/players/'.$player->id)->assertConflict()->assertExactJson([
            'message' => 'Players assigned to a team cannot be deleted.',
        ]);

        $this->assertModelExists($player);
        $this->assertDatabaseHas('team_player', ['team_id' => $team->id, 'player_id' => $player->id]);
    }

    #[Test]
    public function unknown_players_return_json_not_found_responses(): void
    {
        $this->getJson('/api/v1/players/999999')->assertNotFound();
        $this->putJson('/api/v1/players/999999', ['name' => 'Anna'])->assertNotFound();
        $this->deleteJson('/api/v1/players/999999')->assertNotFound();
    }
}
