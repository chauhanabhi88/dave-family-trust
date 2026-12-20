<?php

namespace Modules\Website\Http\Requests\Bulletin;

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
        $maxKb = (int) settings('website', 'pdf_max_kb', config('website.pdf_max_kb_default'));

        return [
            'bulletin.title' => 'required|string|max:255',
            'bulletin.type' => 'required|in:1,2,3,4',
            'bulletin.subtitle' => 'nullable|string|max:255',
            'bulletin.file' => 'nullable|file|mimetypes:application/pdf|max:'.$maxKb,
            'bulletin.publish_date' => 'required|date_format:d-m-Y',
            'bulletin.show_on_home' => 'required|in:1,2',
            'bulletin.sort_order' => 'nullable|integer|min:0',
            'bulletin.status' => 'required|in:1,2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bulletin.file.max' => trans('website::bulletin.messages.file_too_large', ['max' => round((int) settings('website', 'pdf_max_kb', config('website.pdf_max_kb_default')) / 1024, 1)]),
            'bulletin.file.mimetypes' => trans('website::bulletin.messages.file_not_pdf'),
        ];
    }
}
