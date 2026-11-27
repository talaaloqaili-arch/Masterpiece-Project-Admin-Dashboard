<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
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
            'name' => [...$required, 'string', 'max:100', Rule::unique('categories')->ignore($this->route('category'))],
            'description' => [...($partial ? ['sometimes'] : []), 'nullable', 'string', 'max:1000'],
        ];
    }
}
