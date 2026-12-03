<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlayerResource;
use App\Models\Player;

class ShowPlayerController extends Controller
{
    public function __invoke(Player $player): PlayerResource
    {
        return new PlayerResource($player);
    }
}
