<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Http\Controllers\Controller;
use App\Models\Player;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DestroyPlayerController extends Controller
{
    public function __invoke(Player $player): Response|JsonResponse
    {
        return DB::transaction(function () use ($player): Response|JsonResponse {
            $player = Player::whereKey($player->id)->lockForUpdate()->firstOrFail();

            if ($player->teams()->exists()) {
                return response()->json(['message' => 'Players assigned to a team cannot be deleted.'], 409);
            }

            $player->delete();

            return response()->noContent();
        });
    }
}
