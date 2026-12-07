<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class UpdateTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string|Unique>> */
    public function rules(): array
    {
        /** @var Team $team */
        $team = $this->route('team');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('teams', 'name')->ignore($team)],
            'goalkeeper_id' => ['required', 'integer', 'exists:players,id', Rule::unique('team_player', 'player_id')->ignore($team->id, 'team_id')],
            'striker_id' => ['required', 'integer', 'exists:players,id', 'different:goalkeeper_id', Rule::unique('team_player', 'player_id')->ignore($team->id, 'team_id')],
        ];
    }
}
