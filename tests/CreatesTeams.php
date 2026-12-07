<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Support\Facades\DB;

trait CreatesTeams
{
    protected function createTeam(?string $name): int
    {
        return DB::table('teams')->insertGetId(['name' => $name]);
    }
}
