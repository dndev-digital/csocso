<?php

namespace App\Http\Resources;

use App\Models\Championship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Championship */
class UiChampionshipResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'teams_count' => $this->teams_count,
            'games_count' => $this->matches_count, 'played_count' => $this->getAttribute('played_count')];
    }
}
