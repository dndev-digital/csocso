<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Team;

use App\Http\Controllers\Controller;
use App\Http\Resources\TeamResource;
use App\Models\Team;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListTeamsController extends Controller
{
    public function __invoke(): AnonymousResourceCollection
    {
        return TeamResource::collection(Team::with('players')->orderBy('name')->orderBy('id')->paginate(25));
    }
}
