<?php

namespace App\Http\Requests;

use App\Models\UserSkillListing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserSkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'skill_id' => [Rule::requiredIf($creating), 'integer', 'exists:skills,id'],
            'proficiency_level' => ['required', Rule::in([...UserSkillListing::KNOWN_LEVELS, UserSkillListing::LEARNING])],
            'title' => [Rule::requiredIf($creating), 'string', 'min:5', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'day_of_week' => [Rule::requiredIf($creating), 'integer', 'between:0,6'],
            'start_time' => [Rule::requiredIf($creating), 'date_format:H:i'],
            'end_time' => [Rule::requiredIf($creating), 'date_format:H:i', 'after:start_time'],
            'timezone' => [Rule::requiredIf($creating), 'timezone:all'],
        ];
    }

    public function messages(): array
    {
        return [];
    }
}
