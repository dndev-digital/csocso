<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\CreatesTeams;
use Tests\TestCase;

class TeamMigrationTest extends TestCase
{
    use CreatesTeams;
    use LazilyRefreshDatabase;

    #[Test]
    public function teams_are_stored_with_generated_integer_ids(): void
    {
        $firstId = $this->createTeam('Piros Csapat');
        $secondId = $this->createTeam('Kék Csapat');

        $this->assertGreaterThan(0, $firstId);
        $this->assertGreaterThan($firstId, $secondId);
        $this->assertDatabaseHas('teams', ['id' => $firstId, 'name' => 'Piros Csapat']);
        $this->assertDatabaseHas('teams', ['id' => $secondId, 'name' => 'Kék Csapat']);
    }

    #[Test]
    public function duplicate_team_names_are_rejected(): void
    {
        $this->createTeam('Piros Csapat');

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createTeam('Piros Csapat');
    }

    #[Test]
    public function null_team_names_are_rejected(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage("Column 'name' cannot be null");

        $this->createTeam(null);
    }
}
