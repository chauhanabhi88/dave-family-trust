<?php

namespace Modules\Website\Http\Requests\TravelDistance;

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
            'travel_distance.city' => 'required|string|max:100',
            'travel_distance.distance_km' => 'required|integer|min:1|max:5000',
            'travel_distance.sort_order' => 'nullable|integer|min:0',
            'travel_distance.status' => 'required|in:1,2',
        ];
    }
}
