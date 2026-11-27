<?php

namespace App\Http\Requests;

use App\Models\UserSkillListing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'skill_id' => ['required', 'integer', 'exists:skills,id'],
            'title' => ['required', 'string', 'min:5', 'max:255'],
            'proficiency_level' => ['nullable', Rule::in([...UserSkillListing::KNOWN_LEVELS, UserSkillListing::LEARNING])],
            'description' => ['nullable', 'string', 'min:20', 'max:3000'],
            'listing_type' => ['required', Rule::in(UserSkillListing::TYPES)],
            'status' => ['required', Rule::in(UserSkillListing::STATUSES)],
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'timezone' => ['required', 'timezone:all'],
        ];
    }
}
