<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\CreatesChampionships;
use Tests\TestCase;

class ChampionshipMigrationTest extends TestCase
{
    use CreatesChampionships;
    use LazilyRefreshDatabase;

    #[Test]
    public function championships_are_stored_with_generated_integer_ids(): void
    {
        $firstId = $this->createChampionship('Őszi bajnokság');
        $secondId = $this->createChampionship('Téli bajnokság');

        $this->assertGreaterThan(0, $firstId);
        $this->assertGreaterThan($firstId, $secondId);
        $this->assertDatabaseHas('championships', ['id' => $firstId, 'name' => 'Őszi bajnokság']);
        $this->assertDatabaseHas('championships', ['id' => $secondId, 'name' => 'Téli bajnokság']);
    }

    #[Test]
    public function duplicate_championship_names_are_rejected(): void
    {
        $this->createChampionship('Őszi bajnokság');

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createChampionship('Őszi bajnokság');
    }

    #[Test]
    public function null_championship_names_are_rejected(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage("Column 'name' cannot be null");

        $this->createChampionship(null);
    }
}
