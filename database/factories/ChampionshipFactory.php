<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Championship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Championship>
 */
class ChampionshipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array{name: string}
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->sentence(3),
        ];
    }
}
