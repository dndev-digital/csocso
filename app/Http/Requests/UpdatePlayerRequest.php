<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Player;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class UpdatePlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array{name: list<string|Unique>} */
    public function rules(): array
    {
        /** @var Player $player */
        $player = $this->route('player');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('players', 'name')->ignore($player)],
        ];
    }
}
