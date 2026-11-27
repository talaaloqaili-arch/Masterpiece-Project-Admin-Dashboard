<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:60'],
            'tagline' => ['required', 'string', 'max:150'],
            'contact_email' => ['required', 'email', 'max:255'],
            'allow_registration' => ['boolean'],
            'max_active_listings' => ['required', 'integer', 'between:1,100'],
            'announcement' => ['nullable', 'string', 'max:300'],
        ];
    }
}
