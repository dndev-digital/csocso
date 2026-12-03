<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Support\Facades\DB;

trait CreatesChampionships
{
    protected function createChampionship(?string $name): int
    {
        return DB::table('championships')->insertGetId(['name' => $name]);
    }
}
