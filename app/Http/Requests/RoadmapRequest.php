<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RoadmapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'skill_id' => ['required', 'integer', 'exists:skills,id'],
            'level' => ['required', 'in:beginner,intermediate,advanced'],
            'weeks' => ['required', 'integer', 'between:1,52'],
            'goal' => ['nullable', 'string', 'max:300'],
        ];
    }
}
