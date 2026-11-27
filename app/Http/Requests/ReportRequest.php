<?php

namespace App\Http\Requests;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reportable_type' => ['required', Rule::in(array_keys(Report::REPORTABLE_TYPES))],
            'reportable_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'in:spam,harassment,inappropriate,fake,other'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
