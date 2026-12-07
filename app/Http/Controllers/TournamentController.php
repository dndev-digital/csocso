<?php

namespace App\Http\Controllers;

use App\Http\Requests\EntityRequest;
use App\Http\Requests\ResultRequest;
use App\Http\Resources\UiChampionshipResource;
use App\Http\Resources\UiMatchResource;
use App\Http\Resources\UiPlayerResource;
use App\Http\Resources\UiTeamResource;
use App\Models\Championship;
use App\Models\ChampionshipMatch;
use App\Models\Player;
use App\Models\Team;
use App\PlayerRole;
use App\Services\RoundRobinDrawService;
use App\Standings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TournamentController extends Controller
{
    /** @return Builder<Player>|Builder<Team>|Builder<Championship> */
    private function query(string $entity): Builder
    {
        return match ($entity) {
            'players' => Player::with('teams'),
            'teams' => Team::with('players', 'championships'),
            default => Championship::withCount(['teams', 'matches', 'matches as played_count' => fn (Builder $query) => $query->whereNotNull('goals1')]),
        };
    }

    private function resource(Model $model): JsonResource
    {
        return match (true) {
            $model instanceof Player => new UiPlayerResource($model),
            $model instanceof Team => new UiTeamResource($model),
            default => new UiChampionshipResource($model),
        };
    }

    public function index(string $entity): AnonymousResourceCollection
    {
        $models = $this->query($entity)->orderBy('name')->get();

        return match ($entity) {
            'players' => UiPlayerResource::collection($models),
            'teams' => UiTeamResource::collection($models),
            default => UiChampionshipResource::collection($models),
        };
    }

    public function store(EntityRequest $request, string $entity, RoundRobinDrawService $drawService): JsonResponse
    {
        $model = DB::transaction(function () use ($request, $entity, $drawService): Model {
            if ($entity === 'teams') {
                return $this->saveTeam($request);
            }
            if ($entity === 'players') {
                return Player::create($request->safe()->only('name'));
            }
            $teams = Team::orderBy('id')->lockForUpdate()->get();
            if ($teams->count() < 2) {
                throw ValidationException::withMessages(['name' => 'Legalább két csapat szükséges egy bajnoksághoz.']);
            }
            $championship = Championship::create($request->safe()->only('name'));
            $championship->teams()->attach($teams->modelKeys());
            foreach ($drawService->draw($teams->modelKeys()) as $pairing) {
                $championship->matches()->create($pairing);
            }

            return $championship;
        }, 3);

        return $this->resource($this->query($entity)->findOrFail($model->getKey()))->response()->setStatusCode(201);
    }

    public function update(EntityRequest $request, string $entity, int $id): JsonResource
    {
        DB::transaction(function () use ($request, $entity, $id): void {
            $model = $this->query($entity)->lockForUpdate()->findOrFail($id);
            if ($model instanceof Team) {
                $this->saveTeam($request, $model);
            } else {
                $model->update($request->safe()->only('name'));
            }
        }, 3);

        return $this->resource($this->query($entity)->findOrFail($id));
    }

    private function saveTeam(EntityRequest $request, ?Team $team = null): Team
    {
        $goalkeeperId = $request->integer('goalkeeper_id');
        $strikerId = $request->integer('striker_id');
        $players = Player::whereIn('id', [$goalkeeperId, $strikerId])->orderBy('id')->lockForUpdate()->get();
        if ($players->count() !== 2) {
            throw ValidationException::withMessages(['striker_id' => 'Két különböző, létező játékost válassz.']);
        }
        $membership = [$goalkeeperId => ['role' => PlayerRole::Goalkeeper->value], $strikerId => ['role' => PlayerRole::Striker->value]];
        if ($team && $team->championships()->exists()) {
            $current = $team->players()->get()->mapWithKeys(fn (Player $player): array => [$player->id => ['role' => $player->getRelation('pivot')->getAttribute('role')->value]])->all();
            if ($current != $membership) {
                throw ValidationException::withMessages(['goalkeeper_id' => 'Bajnokságban szereplő csapat játékosai már nem módosíthatók.']);
            }
        }
        foreach ($players as $player) {
            if ($player->teams()->when($team, fn (Builder $query) => $query->where('teams.id', '!=', $team->id))->exists()) {
                $field = $player->id === $goalkeeperId ? 'goalkeeper_id' : 'striker_id';
                throw ValidationException::withMessages([$field => 'Ez a játékos már egy másik csapat tagja.']);
            }
        }
        $team ??= new Team;
        $team->fill($request->safe()->only('name'))->save();
        $team->players()->sync($membership);

        return $team;
    }

    public function destroy(string $entity, int $id): Response
    {
        DB::transaction(function () use ($entity, $id): void {
            $model = $this->query($entity)->lockForUpdate()->findOrFail($id);
            if ($model instanceof Player && $model->teams()->exists()) {
                throw ValidationException::withMessages(['delete' => 'Csapathoz rendelt játékos nem törölhető.']);
            }
            if ($model instanceof Team && $model->championships()->exists()) {
                throw ValidationException::withMessages(['delete' => 'Bajnokságban szereplő csapat nem törölhető.']);
            }
            if ($model instanceof Championship) {
                if ($model->matches()->whereNotNull('goals1')->exists()) {
                    throw ValidationException::withMessages(['delete' => 'Lejátszott meccsel rendelkező bajnokság nem törölhető.']);
                }
                $model->matches()->delete();
                $model->teams()->detach();
            }
            $model->delete();
        }, 3);

        return response()->noContent();
    }

    public function show(Championship $championship, Standings $standings): JsonResponse
    {
        $championship->loadCount(['teams', 'matches', 'matches as played_count' => fn (Builder $query) => $query->whereNotNull('goals1')]);

        return response()->json(['data' => [
            'championship' => new UiChampionshipResource($championship),
            'teams' => UiTeamResource::collection($championship->teams()->with('players', 'championships')->orderBy('name')->get()),
            'games' => UiMatchResource::collection($championship->matches()->with('team1', 'team2')->orderBy('played_at')->orderBy('id')->get()),
            'standings' => $standings->table($championship),
            'crawlers' => $standings->crawlers($championship),
            'today' => now()->toDateString(),
        ]]);
    }

    public function matches(Championship $championship): AnonymousResourceCollection
    {
        return UiMatchResource::collection($championship->matches()->with('team1', 'team2')->orderBy('played_at')->orderBy('id')->get());
    }

    public function standings(Championship $championship, Standings $standings): JsonResponse
    {
        return response()->json(['data' => $standings->table($championship)]);
    }

    public function crawlers(Standings $standings): JsonResponse
    {
        return response()->json(['data' => $standings->crawlers()]);
    }

    public function result(ResultRequest $request, ?int $game = null): UiMatchResource
    {
        $saved = DB::transaction(function () use ($request, $game): ChampionshipMatch {
            $championship = Championship::whereKey($request->integer('championship_id'))->lockForUpdate()->firstOrFail();
            $ids = [$request->integer('team1_id'), $request->integer('team2_id')];
            sort($ids);
            $match = $championship->matches()->where('team1_id', $ids[0])->where('team2_id', $ids[1])->lockForUpdate()->first();
            if (! $match || ($game !== null && $match->id !== $game)) {
                throw ValidationException::withMessages(['team2_id' => 'Ez a párosítás nem szerepel a bajnokság sorsolásában.']);
            }
            if ($game === null && $match->goals1 !== null) {
                throw ValidationException::withMessages(['score' => 'Ehhez a párosításhoz már van eredmény. Használd a javítást.']);
            }
            if ($game !== null && $match->goals1 === null) {
                throw ValidationException::withMessages(['score' => 'Csak már rögzített eredmény javítható.']);
            }
            [$first, $second] = array_map('intval', explode(':', $request->string('score')->toString()));
            $reversed = $request->integer('team1_id') !== $match->team1_id;
            $match->update(['played_at' => $request->string('played_at')->toString(), 'goals1' => $reversed ? $second : $first, 'goals2' => $reversed ? $first : $second]);

            return $match->load('team1', 'team2');
        }, 3);

        return new UiMatchResource($saved);
    }
}
