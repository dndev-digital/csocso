<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreMatchResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->exists('played_at')) {
            $this->merge(['played_at' => today()->toDateString()]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'championship_id' => ['required', 'integer', 'exists:championships,id'],
            'team1_id' => ['required', 'integer', 'exists:teams,id'],
            'team2_id' => ['required', 'integer', 'exists:teams,id', 'different:team1_id'],
            'played_at' => ['required', 'date_format:Y-m-d'],
            'result' => ['bail', 'required', 'string', 'regex:/\A(?:10|[0-9]):(?:10|[0-9])\z/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['result.regex' => 'Use two whole numbers from 0 to 10 separated by a colon, for example 10:2.'];
    }

    /** @return list<Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('result')) {
                return;
            }

            [$goals1, $goals2] = array_map('intval', explode(':', $this->string('result')->toString()));

            if ($goals1 === $goals2) {
                $validator->errors()->add('result', 'Draws are not allowed.');
            } elseif (max($goals1, $goals2) !== 10) {
                $validator->errors()->add('result', 'The winning team must score exactly 10 goals.');
            }
        }];
    }
}
