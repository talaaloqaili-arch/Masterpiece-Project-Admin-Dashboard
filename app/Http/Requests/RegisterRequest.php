<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'teach_skill_id' => ['nullable', 'integer', 'exists:skills,id'],
            'learn_skill_id' => ['nullable', 'integer', 'exists:skills,id', 'different:teach_skill_id'],
            'teach_day_of_week' => [Rule::requiredIf($this->filled('teach_skill_id')), 'nullable', 'integer', 'between:0,6'],
            'teach_start_time' => [Rule::requiredIf($this->filled('teach_skill_id')), 'nullable', 'date_format:H:i'],
            'teach_end_time' => [Rule::requiredIf($this->filled('teach_skill_id')), 'nullable', 'date_format:H:i', 'after:teach_start_time'],
            'teach_timezone' => [Rule::requiredIf($this->filled('teach_skill_id')), 'nullable', 'timezone:all'],
            'learn_day_of_week' => [Rule::requiredIf($this->filled('learn_skill_id')), 'nullable', 'integer', 'between:0,6'],
            'learn_start_time' => [Rule::requiredIf($this->filled('learn_skill_id')), 'nullable', 'date_format:H:i'],
            'learn_end_time' => [Rule::requiredIf($this->filled('learn_skill_id')), 'nullable', 'date_format:H:i', 'after:learn_start_time'],
            'learn_timezone' => [Rule::requiredIf($this->filled('learn_skill_id')), 'nullable', 'timezone:all'],
        ];
    }

    public function messages(): array
    {
        return ['learn_skill_id.different' => 'Choose a different skill to learn than the one you teach.'];
    }
}
