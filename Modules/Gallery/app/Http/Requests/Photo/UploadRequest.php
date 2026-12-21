<?php

namespace Modules\Gallery\Http\Requests\Photo;

use Illuminate\Foundation\Http\FormRequest;

/**
 * One photo per request: the manager page sends a bulk selection one file at a time, so a large
 * batch stays inside the host's upload limits.
 */
class UploadRequest extends FormRequest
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
        $max = config('gallery.photo.max_dimension');

        return [
            'file' => [
                'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('gallery.photo.max_kb'),
                "dimensions:max_width={$max},max_height={$max}",
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => mb_strtolower(trans('gallery::gallery_photo.labels.photo'))];
    }
}
