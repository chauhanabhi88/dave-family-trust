<?php

namespace Modules\Management\Http\Requests\PastChairman;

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
            'past_chairman.name' => 'required|string|max:255',
            'past_chairman.designation' => 'required|string|max:255',
            'past_chairman.mobile' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'past_chairman.photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:'.config('management.photo.max_kb'),
            'past_chairman.remove_photo' => 'nullable|boolean',
            'past_chairman.sort_order' => 'nullable|integer|min:0',
            'past_chairman.status' => 'required|in:1,2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(trans('management::past_chairman.labels'))
            ->mapWithKeys(fn (string $label, string $field) => ['past_chairman.'.$field => mb_strtolower($label)])
            ->all();
    }
}
