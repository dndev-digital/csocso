<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChampionshipMatchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call(ChampionshipSeeder::class);

            foreach (Championship::with('teams')->get() as $championship) {
                $teamIds = $championship->teams->pluck('id')->sort()->values();

                foreach ($teamIds as $index => $team1Id) {
                    foreach ($teamIds->slice($index + 1) as $team2Id) {
                        ChampionshipMatch::firstOrCreate([
                            'championship_id' => $championship->id,
                            'team1_id' => $team1Id,
                            'team2_id' => $team2Id,
                        ]);
                    }
                }
            }
        });
    }
}
