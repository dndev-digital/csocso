<?php

declare(strict_types=1);

namespace Tests\Feature\Seeders;

use App\Models\Championship;
use App\Models\Team;
use Database\Seeders\ChampionshipSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ChampionshipSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function a_sample_championship_includes_existing_teams_and_can_be_seeded_repeatedly(): void
    {
        $existingTeam = Team::factory()->withPlayers()->create();
        $this->seed(ChampionshipSeeder::class);
        $championship = Championship::where('name', 'Őszi bajnokság')->sole();
        $originalId = $championship->id;

        $this->seed(ChampionshipSeeder::class);

        $this->assertDatabaseCount('championships', 1);
        $this->assertDatabaseCount('teams', 5);
        $this->assertDatabaseCount('players', 10);
        $this->assertDatabaseCount('championship_team', 5);
        $this->assertSame($originalId, Championship::sole()->id);
        $this->assertDatabaseHas('championship_team', ['championship_id' => $originalId, 'team_id' => $existingTeam->id]);
    }

    #[Test]
    public function reseeding_does_not_add_teams_created_after_the_championship(): void
    {
        $this->seed(ChampionshipSeeder::class);
        $championship = Championship::sole();
        $laterTeam = Team::factory()->withPlayers()->create();

        $this->seed(ChampionshipSeeder::class);

        $this->assertDatabaseCount('championship_team', 4);
        $this->assertDatabaseMissing('championship_team', ['championship_id' => $championship->id, 'team_id' => $laterTeam->id]);
    }
}
