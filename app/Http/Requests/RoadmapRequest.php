<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'target_level' => ['nullable', 'in:intermediate,advanced,expert'],
            'hours_per_week' => ['nullable', 'integer', 'between:1,40'],
            'duration' => ['nullable', 'in:2-weeks,1-month,2-months,3-months,custom'],
            'custom_weeks' => ['nullable', 'required_if:duration,custom', 'integer', 'between:1,52'],
            'weeks' => ['nullable', 'integer', 'between:1,52'],
            'goal' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $levels = ['beginner' => 1, 'intermediate' => 2, 'advanced' => 3, 'expert' => 4];
            $current = $this->input('level');
            $target = $this->input('target_level');

            if (isset($levels[$current], $levels[$target]) && $levels[$target] <= $levels[$current]) {
                $validator->errors()->add('target_level', 'Choose a target level above your current level.');
            }
        });
    }
}
