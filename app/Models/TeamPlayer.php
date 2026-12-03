<?php

declare(strict_types=1);

namespace App\Models;

use App\PlayerRole;
use Illuminate\Database\Eloquent\Relations\Pivot;

class TeamPlayer extends Pivot
{
    protected $table = 'team_player';

    public $timestamps = false;

    /** @return array{role: class-string<PlayerRole>} */
    protected function casts(): array
    {
        return [
            'role' => PlayerRole::class,
        ];
    }
}
