<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\ChampionshipMatch;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMatchResultRequest;
use App\Http\Resources\ChampionshipMatchResource;
use App\Models\ChampionshipMatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreMatchResultController extends Controller
{
    public function __invoke(StoreMatchResultRequest $request): ChampionshipMatchResource
    {
        return DB::transaction(function () use ($request): ChampionshipMatchResource {
            /** @var array{championship_id: int|string, team1_id: int|string, team2_id: int|string, played_at: string, result: string} $data */
            $data = $request->validated();
            $firstTeamId = (int) $data['team1_id'];
            $secondTeamId = (int) $data['team2_id'];
            $match = ChampionshipMatch::where('championship_id', $data['championship_id'])
                ->where('team1_id', min($firstTeamId, $secondTeamId))
                ->where('team2_id', max($firstTeamId, $secondTeamId))
                ->lockForUpdate()->first();

            if ($match === null) {
                throw ValidationException::withMessages(['team2_id' => 'This pairing is not scheduled in the selected championship.']);
            }

            if ($match->played_at !== null) {
                throw ValidationException::withMessages(['result' => 'A result has already been recorded for this pairing.']);
            }

            [$goals1, $goals2] = array_map('intval', explode(':', $data['result']));
            $reversed = $firstTeamId > $secondTeamId;
            $match->update([
                'played_at' => $data['played_at'],
                'goals1' => $reversed ? $goals2 : $goals1,
                'goals2' => $reversed ? $goals1 : $goals2,
            ]);

            return new ChampionshipMatchResource($match);
        });
    }
}
