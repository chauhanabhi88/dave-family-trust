<?php

namespace Modules\Management\Http\Requests\CommitteeMember;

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
            'committee_member.committee_id' => ['required', 'integer', Rule::exists('committee', 'id')->whereNull('deleted_at')],
            'committee_member.name' => 'required|string|max:255',
            'committee_member.role' => 'required|string|max:100',
            'committee_member.mobile' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'committee_member.photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:'.config('management.photo.max_kb'),
            'committee_member.remove_photo' => 'nullable|boolean',
            'committee_member.sort_order' => 'nullable|integer|min:0',
            'committee_member.status' => 'required|in:1,2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(trans('management::committee_member.labels'))
            ->mapWithKeys(fn (string $label, string $field) => ['committee_member.'.$field => mb_strtolower($label)])
            ->all();
    }
}
