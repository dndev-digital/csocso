<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlayerResource;
use App\Models\Player;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListPlayersController extends Controller
{
    public function __invoke(): AnonymousResourceCollection
    {
        return PlayerResource::collection(Player::orderBy('name')->orderBy('id')->paginate(25));
    }
}
