<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Championship;

use App\Http\Controllers\Controller;
use App\Models\Championship;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DestroyChampionshipController extends Controller
{
    public function __invoke(Championship $championship): Response|JsonResponse
    {
        return DB::transaction(function () use ($championship): Response|JsonResponse {
            $championship = Championship::whereKey($championship->id)->lockForUpdate()->firstOrFail();

            if ($championship->matches()->exists()) {
                return response()->json(['message' => 'Championships with fixtures cannot be deleted.'], 409);
            }

            $championship->teams()->detach();
            $championship->delete();

            return response()->noContent();
        });
    }
}
