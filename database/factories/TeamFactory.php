<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Player;
use App\Models\Team;
use App\PlayerRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array{name: string}
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company().' '.fake()->unique()->uuid(),
        ];
    }

    public function withPlayers(): static
    {
        return $this
            ->hasAttached(Player::factory(), ['role' => PlayerRole::Goalkeeper->value], 'players')
            ->hasAttached(Player::factory(), ['role' => PlayerRole::Striker->value], 'players');
    }
}
