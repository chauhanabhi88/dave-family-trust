<?php

namespace Modules\Management\Http\Requests\Trustee;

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
            'trustee.name' => 'required|string|max:255',
            'trustee.designation' => 'required|string|max:255',
            'trustee.mobile' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'trustee.photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:'.config('management.photo.max_kb'),
            'trustee.remove_photo' => 'nullable|boolean',
            'trustee.sort_order' => 'nullable|integer|min:0',
            'trustee.status' => 'required|in:1,2',
            'trustee.show_on_home' => 'required|in:1,2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(trans('management::trustee.labels'))
            ->mapWithKeys(fn (string $label, string $field) => ['trustee.'.$field => mb_strtolower($label)])
            ->all();
    }
}
