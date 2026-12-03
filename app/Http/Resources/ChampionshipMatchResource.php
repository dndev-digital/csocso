<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ChampionshipMatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ChampionshipMatch */
class ChampionshipMatchResource extends JsonResource
{
    /** @return array{id: int, championship_id: int, team1_id: int, team2_id: int, played_at: string|null, goals1: int|null, goals2: int|null, is_played: bool} */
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
        ];
    }
}
