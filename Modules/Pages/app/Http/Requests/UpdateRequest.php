<?php

namespace Modules\Pages\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Pages\Models\Pages;

class UpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $pages = new Pages;
        $rules = [];
        foreach (getLanguageOptions() as $locale => $value) {
            $rules["{$locale}.title"] = 'required';
        }
        $rules['slug'] = ['required', Rule::unique($pages->getTable(), 'slug')->whereNull('deleted_at')->ignore($this->id)];

        $maxPdfKb = (int) settings('website', 'pdf_max_kb', config('website.pdf_max_kb_default', 10240));
        $rules['page_type'] = 'sometimes|in:1,2,3';
        $rules['pdf_file'] = 'nullable|file|mimetypes:application/pdf|max:'.$maxPdfKb;
        $rules['pdf_label'] = 'nullable|string|max:60';
        $rules['sort_order'] = 'nullable|integer|min:0';
        $rules['show_in_menu'] = 'nullable|in:1,2';
        $rules['show_in_quick_links'] = 'nullable|in:1,2';
        $rules['share_image'] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048';

        return $rules;
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    public function messages()
    {
        return [
            'pdf_file.mimetypes' => trans('pages::pages.messages.pdf_invalid'),
            'pdf_file.max' => trans('pages::pages.messages.pdf_too_large', ['size' => round((int) settings('website', 'pdf_max_kb', 10240) / 1024)]),
            // 'page.*.unique' => 'The slug has already been taken.',
        ];
    }
}
