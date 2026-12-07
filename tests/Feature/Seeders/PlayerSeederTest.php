<?php

declare(strict_types=1);

namespace Tests\Feature\Seeders;

use App\Models\Player;
use Database\Seeders\PlayerSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PlayerSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function sample_players_can_be_seeded_repeatedly_without_replacing_existing_players(): void
    {
        $existingPlayer = Player::factory()->create(['name' => 'Kovács Anna']);
        $otherPlayer = Player::factory()->create(['name' => 'Existing Player']);

        $this->seed(PlayerSeeder::class);
        $this->seed(PlayerSeeder::class);

        $this->assertDatabaseCount('players', 9);
        $this->assertDatabaseHas('players', ['id' => $existingPlayer->id, 'name' => 'Kovács Anna']);
        $this->assertDatabaseHas('players', ['name' => 'Farkas Gábor']);
        $this->assertModelExists($otherPlayer);
    }
}
