<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $partial = $this->isMethod('patch');
        $required = $partial ? ['sometimes', 'required'] : ['required'];

        return [
            'category_id' => [...$required, 'integer', 'exists:categories,id'],
            'name' => [...$required, 'string', 'max:100', Rule::unique('skills')->ignore($this->route('skill'))],
            'description' => [...($partial ? ['sometimes'] : []), 'nullable', 'string', 'max:1000'],
        ];
    }
}
