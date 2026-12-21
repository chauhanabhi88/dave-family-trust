<?php

namespace Modules\Donation\Http\Requests\Backend;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Donation\Models\DonorStory;
use Modules\Donation\Support\DonationSettings;

class DonorStoryRequest extends FormRequest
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
        $format = config('core.encrypt.php_datepicker_format');

        $rules = [
            'donor_story.donor_name' => ['required', 'string', 'max:150'],
            'donor_story.city' => ['nullable', 'string', 'max:100'],
            'donor_story.purpose' => ['nullable', 'string', 'max:150'],
            'donor_story.story' => ['nullable', 'string', 'max:500'],
            'donor_story.show_amount' => ['required', 'in:1,2'],
            'donor_story.is_featured' => ['required', 'in:1,2'],
            'donor_story.sort_order' => ['nullable', 'integer', 'min:0'],
            'donor_story.status' => ['required', 'in:1,2'],
            'photo' => [
                'bail', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp',
                'max:'.(int) DonationSettings::get('donor_photo_max_kb'),
                'dimensions:min_width=200,min_height=200,max_width=9000,max_height=9000',
            ],
            'remove_photo' => ['nullable', 'boolean'],
        ];

        // A story added by an admin records its own facts and the donor's agreement.
        if (! $this->story()?->isFromDonation()) {
            $rules['donor_story.amount'] = ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'];
            $rules['donor_story.donation_date'] = ['bail', 'nullable', 'date_format:'.$format, 'before_or_equal:'.now(config('donation.timezone'))->format($format)];
            $rules['donor_story.consent_confirmed'] = ['required', 'in:'.config('core.yes')];
        }

        return $rules;
    }

    private function story(): ?DonorStory
    {
        return $this->route('id') ? DonorStory::find($this->route('id')) : null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(trans('donation::donor_story.labels'))
            ->mapWithKeys(fn (string $label, string $field) => ['donor_story.'.$field => mb_strtolower($label)])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['donor_story.consent_confirmed.required' => trans('donation::donor_story.messages.consent_required')];
    }
}
