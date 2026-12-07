<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'championship_id' => ['bail', 'required', 'integer', 'exists:championships,id'],
            'team1_id' => ['bail', 'required', 'integer', 'exists:teams,id'],
            'team2_id' => ['bail', 'required', 'integer', 'exists:teams,id', 'different:team1_id'],
            'played_at' => ['bail', 'required', 'date_format:Y-m-d'],
            'score' => ['bail', 'required', 'string', 'regex:/^[0-9]{1,5}:[0-9]{1,5}$/D'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('score')) {
                return;
            }
            [$first, $second] = array_map('intval', explode(':', $this->string('score')->toString()));
            if ($first === $second) {
                $validator->errors()->add('score', 'Döntetlen eredmény nem rögzíthető.');
            }
            if (($first !== 10 && $second !== 10) || $first > 10 || $second > 10) {
                $validator->errors()->add('score', 'A győztesnek 10, a vesztesnek 0–9 gólt kell elérnie.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*.required' => 'A mező megadása kötelező.',
            '*.integer' => 'Érvénytelen választás.',
            '*.exists' => 'A kiválasztott adat nem létezik.',
            'team2_id.different' => 'A két csapat nem lehet azonos.',
            'played_at.date_format' => 'Érvényes dátumot adj meg (ÉÉÉÉ-HH-NN).',
            'score.string' => 'Az eredményt 10:2 formátumban add meg.',
            'score.regex' => 'Az eredményt 10:2 formátumban, nemnegatív egész számokkal add meg.',
        ];
    }
}
