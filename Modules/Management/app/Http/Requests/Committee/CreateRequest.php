<?php

namespace Modules\Management\Http\Requests\Committee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'committee.name' => 'required|string|max:255',
            // Unique against soft-deleted committees too: their rows still hold the slug.
            'committee.slug' => ['required', 'string', 'alpha_dash', 'max:191', Rule::unique('committee', 'slug')->ignore($this->route('id'))],
            'committee.description' => 'nullable|string',
            'committee.meta_title' => 'nullable|string|max:255',
            'committee.meta_description' => 'nullable|string|max:255',
            'committee.sort_order' => 'nullable|integer|min:0',
            'committee.status' => 'required|in:1,2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(trans('management::committee.labels'))
            ->mapWithKeys(fn (string $label, string $field) => ['committee.'.$field => mb_strtolower($label)])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['committee.slug.unique' => trans('management::committee.messages.slug_taken')];
    }
}
