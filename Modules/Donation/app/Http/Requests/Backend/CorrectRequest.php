<?php

namespace Modules\Donation\Http\Requests\Backend;

use Illuminate\Foundation\Http\FormRequest;

class CorrectRequest extends FormRequest
{
    protected $errorBag = 'correct';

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

        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:99999999'],
            'payment_date' => ['bail', 'required', 'date_format:'.$format, 'before_or_equal:'.now(config('donation.timezone'))->format($format)],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
