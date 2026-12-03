<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\CreatesPlayers;
use Tests\TestCase;

class PlayerMigrationTest extends TestCase
{
    use CreatesPlayers;
    use LazilyRefreshDatabase;

    #[Test]
    public function players_are_stored_with_generated_integer_ids(): void
    {
        $firstId = $this->createPlayer('Kovács Anna');
        $secondId = $this->createPlayer('Nagy Béla');

        $this->assertGreaterThan(0, $firstId);
        $this->assertGreaterThan($firstId, $secondId);
        $this->assertDatabaseHas('players', ['id' => $firstId, 'name' => 'Kovács Anna']);
        $this->assertDatabaseHas('players', ['id' => $secondId, 'name' => 'Nagy Béla']);
    }

    #[Test]
    public function duplicate_player_names_are_rejected(): void
    {
        $this->createPlayer('Kovács Anna');

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createPlayer('Kovács Anna');
    }

    #[Test]
    public function null_player_names_are_rejected(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage("Column 'name' cannot be null");

        $this->createPlayer(null);
    }
}
