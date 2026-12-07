<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Team;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeamRequest;
use App\Http\Resources\TeamResource;
use App\Models\Player;
use App\Models\Team;
use App\PlayerRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreTeamController extends Controller
{
    public function __invoke(StoreTeamRequest $request): TeamResource
    {
        return DB::transaction(function () use ($request): TeamResource {
            /** @var array{name: string, goalkeeper_id: int|string, striker_id: int|string} $data */
            $data = $request->validated();
            $players = Player::whereIn('id', [$data['goalkeeper_id'], $data['striker_id']])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach (['goalkeeper_id', 'striker_id'] as $field) {
                $player = $players->get($data[$field]);

                if ($player === null) {
                    throw ValidationException::withMessages([$field => 'The selected player does not exist.']);
                }

                if ($player->teams()->exists()) {
                    throw ValidationException::withMessages([$field => 'The selected player already belongs to another team.']);
                }
            }

            $team = Team::create(['name' => $data['name']]);
            $team->players()->attach([
                $data['goalkeeper_id'] => ['role' => PlayerRole::Goalkeeper->value],
                $data['striker_id'] => ['role' => PlayerRole::Striker->value],
            ]);

            return new TeamResource($team->load('players'));
        });
    }
}
