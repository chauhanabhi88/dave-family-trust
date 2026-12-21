<?php

namespace Modules\Gallery\Http\Requests\Album;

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
            'gallery_album.title' => 'required|string|max:255',
            // Unique against soft-deleted albums too: their rows still hold the slug.
            'gallery_album.slug' => ['required', 'string', 'alpha_dash', 'max:191', Rule::unique('gallery_album', 'slug')->ignore($this->route('id'))],
            'gallery_album.description' => 'nullable|string|max:2000',
            'gallery_album.album_date' => 'nullable|date_format:'.config('core.encrypt.php_datepicker_format'),
            'gallery_album.meta_description' => 'nullable|string|max:255',
            'gallery_album.sort_order' => 'nullable|integer|min:0',
            'gallery_album.status' => 'required|in:1,2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(trans('gallery::gallery_album.labels'))
            ->mapWithKeys(fn (string $label, string $field) => ['gallery_album.'.$field => mb_strtolower($label)])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['gallery_album.slug.unique' => trans('gallery::gallery_album.messages.slug_taken')];
    }
}
