<?php

namespace Modules\Donation\Http\Requests\Backend;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Donation\Rules\UniqueVerifiedUtr;

class VerifyRequest extends FormRequest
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
            'upi_reference' => ['bail', 'required', 'string', 'regex:/^[A-Za-z0-9\-\s]{6,40}$/', new UniqueVerifiedUtr((int) $this->route('id'))],
            'publish_story' => ['nullable', 'boolean'],
            'story.donor_name' => ['nullable', 'string', 'max:150'],
            'story.city' => ['nullable', 'string', 'max:100'],
            'story.purpose' => ['nullable', 'string', 'max:150'],
            'story.story' => ['nullable', 'string', 'max:500'],
            'story.show_amount' => ['nullable', 'in:1,2'],
            'story.is_featured' => ['nullable', 'in:1,2'],
            'story.use_photo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['upi_reference' => trans('donation::donation.labels.upi_reference')];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['upi_reference.regex' => trans('donation::donation.messages.utr_format')];
    }

    /**
     * The fields of the "Publish donor story" panel, or null when it was not ticked or this
     * admin may not add stories.
     *
     * @return array<string, mixed>|null
     */
    public function story(): ?array
    {
        if (! $this->boolean('publish_story') || ! $this->user()->can('admin.donor_story.create')) {
            return null;
        }

        return $this->validated('story', []);
    }
}
