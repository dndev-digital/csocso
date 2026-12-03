<?php

declare(strict_types=1);

namespace Tests\Feature\Seeders;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use App\Models\Team;
use Database\Seeders\ChampionshipMatchSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ChampionshipMatchSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function four_sample_teams_generate_six_distinct_pending_fixtures(): void
    {
        $this->seed(ChampionshipMatchSeeder::class);

        $championship = Championship::sole();
        [$a, $b, $c, $d] = $championship->teams()->orderBy('teams.id')->pluck('teams.id')->all();
        $matches = $championship->matches;
        $this->assertDatabaseCount('matches', 6);
        $this->assertEqualsCanonicalizing(
            [[$a, $b], [$a, $c], [$a, $d], [$b, $c], [$b, $d], [$c, $d]],
            $matches->map(fn (ChampionshipMatch $match): array => [$match->team1_id, $match->team2_id])->all(),
        );
        foreach ($matches as $match) {
            $this->assertNull($match->played_at);
            $this->assertNull($match->goals1);
            $this->assertNull($match->goals2);
        }
    }

    #[Test]
    public function reseeding_preserves_played_results_and_original_participants(): void
    {
        $this->seed(ChampionshipMatchSeeder::class);
        $match = ChampionshipMatch::orderBy('id')->firstOrFail();
        $match->update(['goals1' => 10, 'goals2' => 0, 'played_at' => '2026-12-03']);
        $laterTeam = Team::factory()->withPlayers()->create();

        $this->seed(ChampionshipMatchSeeder::class);

        $this->assertDatabaseCount('matches', 6);
        $this->assertDatabaseCount('championship_team', 4);
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'goals1' => 10, 'goals2' => 0, 'played_at' => '2026-12-03']);
        $this->assertDatabaseMissing('matches', ['team1_id' => $laterTeam->id]);
        $this->assertDatabaseMissing('matches', ['team2_id' => $laterTeam->id]);
    }
}
