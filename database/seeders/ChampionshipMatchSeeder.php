<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Championship;
use App\Models\ChampionshipMatch;
use App\Services\RoundRobinDrawService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChampionshipMatchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(RoundRobinDrawService $drawService): void
    {
        DB::transaction(function () use ($drawService): void {
            $this->call(ChampionshipSeeder::class);

            foreach (Championship::with('teams')->get() as $championship) {
                $teamIds = $championship->teams->pluck('id')->sort()->values();

                foreach ($drawService->draw($teamIds->all()) as $pairing) {
                    ChampionshipMatch::firstOrCreate([
                        'championship_id' => $championship->id,
                        ...$pairing,
                    ]);
                }
            }
        });
    }
}
