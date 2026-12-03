<?php

declare(strict_types=1);

namespace Tests\Feature\Seeders;

use App\Models\Player;
use App\Models\Team;
use App\PlayerRole;
use Database\Seeders\TeamSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TeamSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function four_complete_sample_teams_can_be_seeded_repeatedly(): void
    {
        $this->seed(TeamSeeder::class);
        $originalIds = Team::orderBy('name')->pluck('id')->all();

        $this->seed(TeamSeeder::class);

        $this->assertDatabaseCount('teams', 4);
        $this->assertDatabaseCount('players', 8);
        $this->assertDatabaseCount('team_player', 8);
        $this->assertSame($originalIds, Team::orderBy('name')->pluck('id')->all());

        foreach (Team::with('players')->get() as $team) {
            $this->assertCount(2, $team->players);
            $this->assertEqualsCanonicalizing(
                [PlayerRole::Goalkeeper->value, PlayerRole::Striker->value],
                $team->players->map(fn (Player $player): string => $player->toArray()['pivot']['role'])->all(),
            );
        }

        $team = Team::where('name', 'Piros Csapat')->firstOrFail();
        $this->assertSame('Kovács Anna', $team->players()->wherePivot('role', PlayerRole::Goalkeeper->value)->sole()->name);
        $this->assertSame('Nagy Béla', $team->players()->wherePivot('role', PlayerRole::Striker->value)->sole()->name);
    }

    #[Test]
    public function seeding_rolls_back_if_a_sample_player_already_belongs_to_another_team(): void
    {
        $team = Team::factory()->withPlayers()->create();
        $player = $team->players()->wherePivot('role', PlayerRole::Striker->value)->sole();
        $player->update(['name' => 'Farkas Gábor']);

        try {
            $this->seed(TeamSeeder::class);
            $this->fail('Seeding must reject a player who already belongs to another team.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseCount('teams', 1);
            $this->assertDatabaseCount('players', 2);
            $this->assertDatabaseCount('team_player', 2);
            $this->assertModelExists($team);
            $this->assertDatabaseHas('team_player', ['team_id' => $team->id, 'player_id' => $player->id]);
        }
    }
}
