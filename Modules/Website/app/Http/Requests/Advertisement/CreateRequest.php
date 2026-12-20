<?php

namespace Modules\Website\Http\Requests\Advertisement;

use Illuminate\Foundation\Http\FormRequest;

class CreateRequest extends FormRequest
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
            'advertisement.title' => 'required|string|max:255',
            'advertisement.advertiser_name' => 'nullable|string|max:150',
            'advertisement.image' => 'required|image|mimes:jpg,jpeg,png,webp|max:3072',
            'advertisement.link_url' => ['nullable', 'url:http,https', 'max:255'],
            'advertisement.start_date' => 'required|date_format:d-m-Y',
            'advertisement.end_date' => 'required|date_format:d-m-Y|after_or_equal:advertisement.start_date',
            'advertisement.sort_order' => 'nullable|integer|min:0',
            'advertisement.status' => 'required|in:1,2',
        ];
    }
}
