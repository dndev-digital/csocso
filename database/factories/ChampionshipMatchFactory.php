<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChampionshipMatch>
 */
class ChampionshipMatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'championship_id' => Championship::factory()
                ->hasAttached(TeamFactory::new()->withPlayers()->count(2), [], 'teams'),

            'team1_id' => /** @param array{championship_id: int} $attributes */
            static fn (array $attributes): int => Championship::findOrFail($attributes['championship_id'])
                ->teams()->orderBy('teams.id')->firstOrFail()->id,

            'team2_id' => /** @param array{championship_id: int} $attributes */
                static fn (array $attributes): int => Championship::findOrFail($attributes['championship_id'])
                    ->teams()->orderBy('teams.id')->skip(1)->firstOrFail()->id,
            'played_at' => null,
            'goals1' => null,
            'goals2' => null,
        ];
    }

    public function played(): static
    {
        return $this->state(fn (): array => [
            'played_at' => today()->toDateString(),
            'goals1' => 10,
            'goals2' => 2,
        ]);
    }
}
