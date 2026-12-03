<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use App\Models\Team;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ChampionshipTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function a_championship_can_be_created_with_a_name(): void
    {
        $championship = Championship::create(['name' => 'Őszi bajnokság']);

        $this->assertModelExists($championship);
        $this->assertDatabaseHas('championships', ['id' => $championship->id, 'name' => 'Őszi bajnokság']);
    }

    #[Test]
    public function a_championship_id_cannot_be_overwritten_through_mass_assignment(): void
    {
        $championship = Championship::factory()->create();
        $originalId = $championship->id;

        $championship->update(['id' => $originalId + 100, 'name' => 'Téli bajnokság']);

        $this->assertSame($originalId, $championship->refresh()->id);
        $this->assertDatabaseHas('championships', ['id' => $originalId, 'name' => 'Téli bajnokság']);
    }

    #[Test]
    public function a_championship_returns_only_its_participating_teams(): void
    {
        $firstTeam = Team::factory()->withPlayers()->create();
        $secondTeam = Team::factory()->withPlayers()->create();
        Team::factory()->withPlayers()->create();
        $championship = Championship::factory()->create();
        $championship->teams()->attach([$firstTeam->id, $secondTeam->id]);

        $teams = $championship->teams;

        $this->assertEqualsCanonicalizing([$firstTeam->id, $secondTeam->id], $teams->pluck('id')->all());
        $this->assertDatabaseHas('championship_team', ['championship_id' => $championship->id, 'team_id' => $firstTeam->id]);
        $this->assertDatabaseHas('championship_team', ['championship_id' => $championship->id, 'team_id' => $secondTeam->id]);
    }

    #[Test]
    public function a_championship_returns_only_its_own_matches(): void
    {
        $match = ChampionshipMatch::factory()->create();
        ChampionshipMatch::factory()->create();

        $matches = $match->championship->matches;

        $this->assertSame([$match->id], $matches->pluck('id')->all());
    }
}
