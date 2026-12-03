<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Championship;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChampionshipResource;
use App\Models\Championship;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListChampionshipsController extends Controller
{
    public function __invoke(): AnonymousResourceCollection
    {
        return ChampionshipResource::collection(
            Championship::withCount(['teams', 'matches'])->orderBy('name')->orderBy('id')->paginate(25),
        );
    }
}
