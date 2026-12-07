<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Team;
use App\PlayerRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Team */
class TeamResource extends JsonResource
{
    /** @return array{id: int, name: string, goalkeeper: PlayerResource, striker: PlayerResource} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'goalkeeper' => new PlayerResource($this->players->firstWhere('pivot.role', PlayerRole::Goalkeeper)),
            'striker' => new PlayerResource($this->players->firstWhere('pivot.role', PlayerRole::Striker)),
        ];
    }
}
