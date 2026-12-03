<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Player;
use App\Models\Team;
use App\PlayerRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TeamSeeder extends Seeder
{
    /** @var list<array{name: string, goalkeeper: string, striker: string}> */
    private const array TEAMS = [
        [
            'name' => 'Piros Csapat',
            'goalkeeper' => 'Kovács Anna',
            'striker' => 'Nagy Béla',
        ],
        [
            'name' => 'Kék Csapat',
            'goalkeeper' => 'Szabó Csilla',
            'striker' => 'Tóth Dávid',
        ],
        [
            'name' => 'Zöld Csapat',
            'goalkeeper' => 'Varga Eszter',
            'striker' => 'Kiss Ferenc',
        ],
        [
            'name' => 'Sárga Csapat',
            'goalkeeper' => 'Molnár Gabriella',
            'striker' => 'Farkas Gábor',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call(PlayerSeeder::class);

            foreach (self::TEAMS as $teamData) {
                $team = Team::firstOrCreate(['name' => $teamData['name']]);
                $goalkeeper = Player::where('name', $teamData['goalkeeper'])->firstOrFail();
                $striker = Player::where('name', $teamData['striker'])->firstOrFail();

                $team->players()->syncWithoutDetaching([
                    $goalkeeper->id => ['role' => PlayerRole::Goalkeeper->value],
                    $striker->id => ['role' => PlayerRole::Striker->value],
                ]);
            }
        });
    }
}
