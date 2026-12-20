<?php

namespace Modules\Website\Http\Requests\StudentCorner;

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
        $consentRequired = (string) $this->input('student_corner.status') === (string) config('core.enabled');

        return [
            'student_corner.student_name' => 'required|string|max:150',
            'student_corner.photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:3072|dimensions:min_width=400,min_height=480',
            'student_corner.category' => 'required|in:1,2,3,4,5,6',
            'student_corner.achievement' => 'required|string|max:200',
            'student_corner.award' => 'nullable|string|max:100',
            'student_corner.event_name' => 'nullable|string|max:150',
            'student_corner.class_or_course' => 'nullable|string|max:100',
            'student_corner.institution' => 'nullable|string|max:150',
            'student_corner.parent_name' => 'nullable|string|max:150',
            'student_corner.customer_id' => 'nullable|integer|exists:customer,id',
            'student_corner.city' => 'nullable|string|max:100',
            'student_corner.achievement_date' => 'required|date_format:d-m-Y|before_or_equal:today',
            'student_corner.description' => 'nullable|string|max:1000',
            'student_corner.guardian_consent' => $consentRequired ? 'required|in:1' : 'nullable|in:1,2',
            'student_corner.show_on_home' => 'required|in:1,2',
            'student_corner.sort_order' => 'nullable|integer|min:0',
            'student_corner.status' => 'required|in:1,2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_corner.guardian_consent.required' => trans('website::student_corner.messages.consent_required'),
            'student_corner.guardian_consent.in' => trans('website::student_corner.messages.consent_required'),
        ];
    }
}
