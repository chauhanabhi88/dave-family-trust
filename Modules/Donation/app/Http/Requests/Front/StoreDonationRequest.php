<?php

namespace Modules\Donation\Http\Requests\Front;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;
use Modules\Core\Rules\Captcha;
use Modules\Core\Rules\Honeypot;
use Modules\Donation\Rules\UniqueActiveScreenshot;
use Modules\Donation\Support\DonationSettings;

class StoreDonationRequest extends FormRequest
{
    /**
     * Enough for any phone photo, and small enough to be resized in memory.
     */
    private const DIMENSIONS = 'dimensions:min_width=200,min_height=200,max_width=9000,max_height=9000';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // A bot filled the hidden field: nothing is stored and nothing is explained.
        if (filled($this->input('website_url'))) {
            throw new HttpResponseException(redirect()->route('donation.index', updateUrlParams()));
        }

        $changes = [];

        if (is_string($amount = $this->input('amount'))) {
            $changes['amount'] = str_replace([',', ' '], '', $amount);
        }

        // The browser's date picker sends Y-m-d; everything else in the CMS speaks d-m-Y.
        $date = $this->input('payment_date');
        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $changes['payment_date'] = implode('-', array_reverse(explode('-', $date)));
        }

        $this->merge($changes);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $today = now(config('donation.timezone'));
        $oldest = $today->copy()->subDays(config('donation.payment_date_max_age_days'));

        $rules = [
            'amount' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:'.DonationSettings::minAmount(), 'max:'.DonationSettings::maxAmount()],
            'donor_name' => ['required', 'string', 'max:150'],
            'donor_email' => ['required', 'email:rfc', 'max:191'],
            'donor_phone' => ['required', 'regex:/^[0-9+\-\s]{10,15}$/'],
            'donor_address' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:'.implode(',', config('donation.payment_methods'))],
            'payment_date' => [
                'bail', 'required', 'date_format:d-m-Y',
                'before_or_equal:'.$today->format('d-m-Y'), 'after_or_equal:'.$oldest->format('d-m-Y'),
            ],
            'screenshot' => [
                'bail', 'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp',
                'max:'.(int) DonationSettings::get('screenshot_max_kb'), self::DIMENSIONS, new UniqueActiveScreenshot,
            ],
            'donor_message' => ['nullable', 'string', 'max:500'],
            'consent_show_name' => ['nullable', 'in:1,2'],
            'consent_show_amount' => ['nullable', 'in:1,2'],
            'captcha' => Captcha::rules('donation'),
            'website_url' => [new Honeypot],
        ];

        // Without consent the photo is ignored, whatever it is.
        if ((int) $this->input('consent_show_name') === (int) config('core.yes')) {
            $rules['donor_photo'] = [
                'bail', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp',
                'max:'.(int) DonationSettings::get('donor_photo_max_kb'), self::DIMENSIONS,
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $rupees = fn (float $amount) => preg_replace('/\.00$/', '', format_inr($amount));

        return [
            'amount.min' => trans('donation::frontend.validation.min_amount', ['min' => $rupees(DonationSettings::minAmount())]),
            'amount.max' => trans('donation::frontend.validation.max_amount', ['max' => $rupees(DonationSettings::maxAmount())]),
            'donor_phone.regex' => trans('donation::frontend.validation.phone'),
            'payment_date.date_format' => trans('donation::frontend.validation.payment_date'),
            'payment_date.before_or_equal' => trans('donation::frontend.validation.payment_date_future'),
            'payment_date.after_or_equal' => trans('donation::frontend.validation.payment_date_old', ['days' => config('donation.payment_date_max_age_days')]),
            'screenshot.required' => trans('donation::frontend.validation.screenshot_required'),
            'screenshot.uploaded' => trans('donation::frontend.validation.upload_failed'),
            'donor_photo.uploaded' => trans('donation::frontend.validation.upload_failed'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return trans('donation::frontend.attributes');
    }

    /**
     * The values to store: the date as Y-m-d, the mobile number without spaces or dashes.
     *
     * @return array<string, mixed>
     */
    public function donationData(): array
    {
        $data = $this->safe()->except(['screenshot', 'donor_photo', 'captcha', 'website_url']);
        $data['payment_date'] = Carbon::createFromFormat('d-m-Y', $data['payment_date'])->toDateString();
        $data['donor_phone'] = preg_replace('/[\s\-]+/', '', $data['donor_phone']);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return route('donation.index', updateUrlParams()).'#donate';
    }
}
