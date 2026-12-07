<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ChampionshipMatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ChampionshipMatch */
class ChampionshipMatchResource extends JsonResource
{
    /** @return array{id: int, championship_id: int, team1_id: int, team2_id: int, played_at: string|null, goals1: int|null, goals2: int|null, is_played: bool, winner_team_id: int|null, crawling_team_id: int|null} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'championship_id' => $this->championship_id,
            'team1_id' => $this->team1_id,
            'team2_id' => $this->team2_id,
            'played_at' => $this->played_at?->toDateString(),
            'goals1' => $this->goals1,
            'goals2' => $this->goals2,
            'is_played' => $this->played_at !== null,
            'winner_team_id' => $this->played_at === null ? null : ($this->goals1 > $this->goals2 ? $this->team1_id : $this->team2_id),
            'crawling_team_id' => $this->goals1 === 0 ? $this->team1_id : ($this->goals2 === 0 ? $this->team2_id : null),
        ];
    }
}
