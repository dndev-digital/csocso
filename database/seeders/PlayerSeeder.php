<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Player;
use Illuminate\Database\Seeder;

class PlayerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'Kovács Anna',
            'Nagy Béla',
            'Szabó Csilla',
            'Tóth Dávid',
            'Varga Eszter',
            'Kiss Ferenc',
            'Molnár Gabriella',
            'Farkas Gábor',
        ] as $name) {
            Player::firstOrCreate(['name' => $name]);
        }
    }
}
