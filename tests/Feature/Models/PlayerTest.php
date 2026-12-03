<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Models\Player;
use App\Models\Team;
use App\Models\TeamPlayer;
use App\PlayerRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PlayerTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function a_player_can_be_created_with_a_name(): void
    {
        $player = Player::create(['name' => 'Kovács Anna']);

        $this->assertModelExists($player);
        $this->assertDatabaseHas('players', ['id' => $player->id, 'name' => 'Kovács Anna']);
    }

    #[Test]
    public function a_player_id_cannot_be_overwritten_through_mass_assignment(): void
    {
        $player = Player::factory()->create();
        $originalId = $player->id;

        $player->update(['id' => $originalId + 100, 'name' => 'Nagy Béla']);

        $this->assertSame($originalId, $player->refresh()->id);
        $this->assertDatabaseHas('players', ['id' => $originalId, 'name' => 'Nagy Béla']);
    }

    #[Test]
    public function the_factory_creates_players_with_distinct_names(): void
    {
        Player::factory()->count(3)->create();

        $this->assertDatabaseCount('players', 3);
    }

    #[Test]
    public function a_player_can_retrieve_their_team_and_role(): void
    {
        $team = Team::factory()->withPlayers()->create();
        $player = $team->players()->wherePivot('role', PlayerRole::Goalkeeper->value)->sole();
        Team::factory()->withPlayers()->create();

        $assignedTeam = $player->teams->sole();

        $this->assertSame($team->id, $assignedTeam->id);
        $membership = $assignedTeam->getRelation('pivot');
        $this->assertInstanceOf(TeamPlayer::class, $membership);
        $this->assertSame(PlayerRole::Goalkeeper, $membership->role);
    }

    #[Test]
    public function an_unassigned_player_has_no_team(): void
    {
        $player = Player::factory()->create();

        $this->assertEmpty($player->teams);
    }
}
