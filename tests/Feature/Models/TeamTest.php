<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use App\Models\Player;
use App\Models\Team;
use App\PlayerRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function a_team_can_be_created_with_a_name(): void
    {
        $team = Team::create(['name' => 'Piros Csapat']);

        $this->assertModelExists($team);
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Piros Csapat']);
    }

    #[Test]
    public function a_team_id_cannot_be_overwritten_through_mass_assignment(): void
    {
        $team = Team::factory()->create();
        $originalId = $team->id;

        $team->update(['id' => $originalId + 100, 'name' => 'Kék Csapat']);

        $this->assertSame($originalId, $team->refresh()->id);
        $this->assertDatabaseHas('teams', ['id' => $originalId, 'name' => 'Kék Csapat']);
    }

    #[Test]
    public function the_factory_creates_a_team_with_a_goalkeeper_and_a_striker(): void
    {
        $team = Team::factory()->withPlayers()->create();
        Team::factory()->withPlayers()->create();

        $players = $team->players;

        $this->assertCount(2, $players);
        $this->assertEqualsCanonicalizing(
            [PlayerRole::Goalkeeper->value, PlayerRole::Striker->value],
            $players->map(fn (Player $player): string => $player->toArray()['pivot']['role'])->all(),
        );
    }

    #[Test]
    public function a_team_can_retrieve_multiple_championships(): void
    {
        $team = Team::factory()->withPlayers()->create();
        $firstChampionship = Championship::factory()->create();
        $secondChampionship = Championship::factory()->create();
        Championship::factory()->create();
        $team->championships()->attach([$firstChampionship->id, $secondChampionship->id]);

        $championships = $team->championships;

        $this->assertEqualsCanonicalizing(
            [$firstChampionship->id, $secondChampionship->id],
            $championships->pluck('id')->all(),
        );
    }

    #[Test]
    public function a_team_can_retrieve_matches_in_either_position_without_unrelated_matches(): void
    {
        [$firstTeam, $middleTeam, $lastTeam] = Team::factory()->withPlayers()->count(3)->create()->all();
        $championship = Championship::factory()->create();
        $championship->teams()->attach([$firstTeam->id, $middleTeam->id, $lastTeam->id]);
        $firstMatch = ChampionshipMatch::factory()->for($championship)->create([
            'team1_id' => $firstTeam->id, 'team2_id' => $middleTeam->id,
        ]);
        $secondMatch = ChampionshipMatch::factory()->for($championship)->create([
            'team1_id' => $middleTeam->id, 'team2_id' => $lastTeam->id,
        ]);
        ChampionshipMatch::factory()->for($championship)->create([
            'team1_id' => $firstTeam->id, 'team2_id' => $lastTeam->id,
        ]);

        $this->assertSame([$secondMatch->id], $middleTeam->matchesAsTeam1->pluck('id')->all());
        $this->assertSame([$firstMatch->id], $middleTeam->matchesAsTeam2->pluck('id')->all());
    }
}
