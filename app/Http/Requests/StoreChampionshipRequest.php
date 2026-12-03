<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreChampionshipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array{name: list<string|Unique>} */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255', Rule::unique('championships', 'name')]];
    }
}
