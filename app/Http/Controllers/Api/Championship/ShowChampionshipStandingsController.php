<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Championship;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChampionshipStandingResource;
use App\Models\Championship;
use App\Services\ChampionshipStandingsQuery;
use App\Services\ChampionshipStandingsService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class ShowChampionshipStandingsController extends Controller
{
    public function __invoke(
        Championship $championship,
        ChampionshipStandingsQuery $query,
        ChampionshipStandingsService $standings,
    ): AnonymousResourceCollection {
        return DB::transaction(function () use ($championship, $query, $standings): AnonymousResourceCollection {
            $totals = $query->totals($championship);
            $headToHead = $query->headToHead($championship, $totals);

            return ChampionshipStandingResource::collection($standings->calculate($totals, $headToHead));
        });
    }
}
