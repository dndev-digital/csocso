<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Team;

use App\Http\Controllers\Controller;
use App\Models\Team;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DestroyTeamController extends Controller
{
    public function __invoke(Team $team): Response|JsonResponse
    {
        return DB::transaction(function () use ($team): Response|JsonResponse {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($team->championships()->exists()) {
                return response()->json(['message' => 'Teams participating in a championship cannot be deleted.'], 409);
            }

            $team->delete();

            return response()->noContent();
        });
    }
}
