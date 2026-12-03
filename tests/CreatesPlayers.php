<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Support\Facades\DB;

trait CreatesPlayers
{
    protected function createPlayer(?string $name): int
    {
        return DB::table('players')->insertGetId(['name' => $name]);
    }
}
