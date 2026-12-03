<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Championship;
use App\Models\Team;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChampionshipSeeder extends Seeder
{
    /** @var list<array{name: string}> */
    private const array CHAMPIONSHIPS = [
        ['name' => 'Őszi bajnokság'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call(TeamSeeder::class);

            foreach (self::CHAMPIONSHIPS as $championshipData) {
                $championship = Championship::firstOrCreate($championshipData);

                if ($championship->wasRecentlyCreated) {
                    $championship->teams()->attach(Team::pluck('id'));
                }
            }
        });
    }
}
