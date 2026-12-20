<?php

namespace Modules\Website\Http\Requests\ImportantDate;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'important_date.date_label' => 'required|string|max:100',
            'important_date.title' => 'required|string|max:255',
            'important_date.description' => 'nullable|string|max:2000',
            'important_date.event_date' => 'nullable|date_format:d-m-Y',
            'important_date.sort_order' => 'nullable|integer|min:0',
            'important_date.status' => 'required|in:1,2',
        ];
    }
}
