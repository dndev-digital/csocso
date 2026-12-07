<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MigrationLifecycleTest extends TestCase
{
    use DatabaseMigrations;

    #[Test]
    public function tournament_migrations_can_be_rolled_back_individually_and_migrated_again(): void
    {
        $tables = ['players', 'teams', 'team_player', 'championships', 'championship_team', 'matches'];
        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }

        $this->artisan('migrate:rollback', ['--step' => 1, '--no-interaction' => true])->assertSuccessful();
        $this->assertTrue(Schema::hasTable('matches'));
        foreach (array_reverse($tables) as $table) {
            $this->artisan('migrate:rollback', ['--step' => 1, '--no-interaction' => true])->assertSuccessful();
            $this->assertFalse(Schema::hasTable($table), $table);
        }
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('cache'));
        $this->assertTrue(Schema::hasTable('jobs'));

        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();
        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
        $this->assertDatabaseCount('migrations', 10);
    }
}
