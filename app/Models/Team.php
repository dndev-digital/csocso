<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    /** @return BelongsToMany<Player, $this, TeamPlayer> */
    public function players(): BelongsToMany
    {
        return $this->belongsToMany(Player::class, 'team_player')
            ->using(TeamPlayer::class)
            ->withPivot('role');
    }

    /** @return BelongsToMany<Championship, $this> */
    public function championships(): BelongsToMany
    {
        return $this->belongsToMany(Championship::class, 'championship_team');
    }

    /** @return HasMany<ChampionshipMatch, $this> */
    public function matchesAsTeam1(): HasMany
    {
        return $this->hasMany(ChampionshipMatch::class, 'team1_id');
    }

    /** @return HasMany<ChampionshipMatch, $this> */
    public function matchesAsTeam2(): HasMany
    {
        return $this->hasMany(ChampionshipMatch::class, 'team2_id');
    }
}
