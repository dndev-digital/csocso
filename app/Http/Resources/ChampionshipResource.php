<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Championship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/** @mixin Championship */
class ChampionshipResource extends JsonResource
{
    /** @return array{id: int, name: string, teams_count: int|MissingValue, matches_count: int|MissingValue, teams: AnonymousResourceCollection, matches: AnonymousResourceCollection} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'teams_count' => $this->whenCounted('teams'),
            'matches_count' => $this->whenCounted('matches'),
            'teams' => TeamResource::collection($this->whenLoaded('teams')),
            'matches' => ChampionshipMatchResource::collection($this->whenLoaded('matches')),
        ];
    }
}
