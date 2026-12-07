<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Models\ChampionshipMatch;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ChampionshipMatchTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function a_pending_match_can_be_created_with_its_championship_and_teams(): void
    {
        $attributes = ChampionshipMatch::factory()->raw();

        $match = ChampionshipMatch::create([...$attributes, 'id' => 999999]);

        $this->assertModelExists($match);
        $this->assertNotSame(999999, $match->id);
        $this->assertSame($attributes['championship_id'], $match->championship->id);
        $this->assertSame($attributes['team1_id'], $match->team1->id);
        $this->assertSame($attributes['team2_id'], $match->team2->id);
        $this->assertNull($match->played_at);
        $this->assertNull($match->goals1);
        $this->assertNull($match->goals2);
    }

    #[Test]
    public function completed_results_use_integer_scores_and_an_immutable_date(): void
    {
        $match = ChampionshipMatch::factory()->create();

        $match->update(['goals1' => '10', 'goals2' => '0', 'played_at' => '2026-12-03']);
        $match->refresh();

        $this->assertSame(10, $match->goals1);
        $this->assertSame(0, $match->goals2);
        $this->assertInstanceOf(CarbonImmutable::class, $match->played_at);
        $this->assertSame('2026-12-03', $match->played_at->toDateString());
        $this->assertSame('2026-12-03', $match->toArray()['played_at']);
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'goals1' => 10, 'goals2' => 0, 'played_at' => '2026-12-03']);
    }

    #[Test]
    public function the_factory_can_create_a_played_match(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-03 12:00:00'));

        $match = ChampionshipMatch::factory()->played()->create();

        $this->assertDatabaseHas('matches', ['id' => $match->id, 'goals1' => 10, 'goals2' => 2, 'played_at' => '2026-12-03']);
    }
}
