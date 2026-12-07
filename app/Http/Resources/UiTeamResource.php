<?php

namespace App\Http\Resources;

use App\Models\Team;
use App\PlayerRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Team */
class UiTeamResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $goalkeeper = $this->players->first(fn ($player) => $player->getRelation('pivot')->getAttribute('role') === PlayerRole::Goalkeeper);
        $striker = $this->players->first(fn ($player) => $player->getRelation('pivot')->getAttribute('role') === PlayerRole::Striker);

        return ['id' => $this->id, 'name' => $this->name,
            'goalkeeper_id' => $goalkeeper?->id, 'striker_id' => $striker?->id,
            'goalkeeper' => $goalkeeper?->name, 'striker' => $striker?->name,
            'membership_locked' => $this->championships->isNotEmpty()];
    }
}
