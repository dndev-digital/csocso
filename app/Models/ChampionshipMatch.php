<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ChampionshipMatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['championship_id', 'team1_id', 'team2_id', 'played_at', 'goals1', 'goals2'])]
class ChampionshipMatch extends Model
{
    /** @use HasFactory<ChampionshipMatchFactory> */
    use HasFactory;

    protected $table = 'matches';

    /** @return array{played_at: 'immutable_date:Y-m-d', goals1: 'integer', goals2: 'integer'} */
    protected function casts(): array
    {
        return [
            'played_at' => 'immutable_date:Y-m-d',
            'goals1' => 'integer',
            'goals2' => 'integer',
        ];
    }

    /** @return BelongsTo<Championship, $this> */
    public function championship(): BelongsTo
    {
        return $this->belongsTo(Championship::class);
    }

    /** @return BelongsTo<Team, $this> */
    public function team1(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team1_id');
    }

    /** @return BelongsTo<Team, $this> */
    public function team2(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team2_id');
    }
}
