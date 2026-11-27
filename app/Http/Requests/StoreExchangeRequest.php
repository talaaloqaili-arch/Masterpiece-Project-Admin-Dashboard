<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExchangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('requestExchange', $this->route('listing'));
    }

    public function rules(): array
    {
        return [
            'offered_skill_id' => ['required', 'integer', 'exists:skills,id'],
            'message' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
