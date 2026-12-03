<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\RoundRobinDrawService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class RoundRobinDrawServiceTest extends TestCase
{
    #[Test]
    public function every_team_plays_every_other_team_once_in_input_order(): void
    {
        $pairings = (new RoundRobinDrawService)->draw([42, 7, 100, 19]);

        $this->assertSame([
            ['team1_id' => 42, 'team2_id' => 7],
            ['team1_id' => 42, 'team2_id' => 100],
            ['team1_id' => 42, 'team2_id' => 19],
            ['team1_id' => 7, 'team2_id' => 100],
            ['team1_id' => 7, 'team2_id' => 19],
            ['team1_id' => 100, 'team2_id' => 19],
        ], $pairings);
    }

    /** @param list<int> $teamIds */
    #[Test]
    #[DataProvider('smallDraws')]
    public function small_draws_contain_only_available_pairings(array $teamIds, int $expectedCount): void
    {
        $this->assertCount($expectedCount, (new RoundRobinDrawService)->draw($teamIds));
    }

    /** @return array<string, array{list<int>, int}> */
    public static function smallDraws(): array
    {
        return [
            'no teams' => [[], 0],
            'one team' => [[42], 0],
            'two teams' => [[42, 7], 1],
        ];
    }
}
