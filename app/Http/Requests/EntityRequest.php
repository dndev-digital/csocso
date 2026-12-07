<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EntityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $entity = $this->route('entity');
        $table = match ($entity) {
            'players' => 'players',
            'teams' => 'teams',
            default => 'championships',
        };
        $rules = ['name' => ['bail', 'required', 'string', 'max:255', Rule::unique($table)->ignore($this->route('id'))]];
        if ($entity === 'teams') {
            $rules['goalkeeper_id'] = ['bail', 'required', 'integer', 'exists:players,id'];
            $rules['striker_id'] = ['bail', 'required', 'integer', 'exists:players,id', 'different:goalkeeper_id'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'A név megadása kötelező.',
            'name.string' => 'A név szöveg legyen.',
            'name.max' => 'A név legfeljebb 255 karakter lehet.',
            'name.unique' => 'Ez a név már foglalt.',
            '*.required' => 'Válassz játékost.',
            '*.integer' => 'Érvénytelen játékos.',
            '*.exists' => 'A kiválasztott játékos nem létezik.',
            'striker_id.different' => 'A kapus és a csatár nem lehet ugyanaz a játékos.',
        ];
    }
}
