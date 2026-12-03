<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlayerRequest;
use App\Http\Resources\PlayerResource;
use App\Models\Player;

class StorePlayerController extends Controller
{
    public function __invoke(StorePlayerRequest $request): PlayerResource
    {
        return new PlayerResource(Player::create($request->validated()));
    }
}
