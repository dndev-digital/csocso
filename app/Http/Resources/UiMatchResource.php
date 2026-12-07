<?php

namespace App\Http\Resources;

use App\Models\ChampionshipMatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ChampionshipMatch */
class UiMatchResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $played = $this->goals1 !== null;

        return ['id' => $this->id, 'championship_id' => $this->championship_id,
            'team1_id' => $this->team1_id, 'team2_id' => $this->team2_id,
            'team1' => $this->team1->name, 'team2' => $this->team2->name,
            'played_at' => $this->played_at?->format('Y-m-d'),
            'goals1' => $this->goals1, 'goals2' => $this->goals2,
            'winner_id' => $played ? ($this->goals1 > $this->goals2 ? $this->team1_id : $this->team2_id) : null,
            'crawler_id' => $played ? ($this->goals1 === 0 ? $this->team1_id : ($this->goals2 === 0 ? $this->team2_id : null)) : null];
    }
}
