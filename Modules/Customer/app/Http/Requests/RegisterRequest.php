<?php

namespace Modules\Customer\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Rules\Captcha;
use Modules\Core\Rules\Honeypot;
use Modules\Customer\Contracts\RegistrationExtension;
use Modules\Customer\Models\Customer;

class RegisterRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $minPasswordLength = (int) settings('customer', 'min_password_length', 8) ?: 8;
        $maxPasswordLength = (int) settings('customer', 'max_password_length', 64) ?: 64;
        $customer = new Customer;
        // The DNS check needs network access, so it is skipped in local and test runs.
        $emailRule = app()->environment(['local', 'testing']) ? 'email:rfc' : 'email:rfc,dns';

        return array_merge([
            'first_name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => ['required', $emailRule, 'max:191', 'unique:'.$customer->getTable().',email,NULL,id,deleted_at,NULL'],
            'password' => [
                'required',
                'confirmed',
                'min:'.$minPasswordLength,             // must be at least 10 characters in length
                'max:'.$maxPasswordLength,
                'regex:/[a-z]/',      // must contain at least one lowercase letter
                'regex:/[A-Z]/',      // must contain at least one uppercase letter
                'regex:/[0-9]/',      // must contain at least one digit
                'regex:'.config('core.special_character_regex_server'), // must contain a special character
            ],
            'contact_number' => ['required', 'regex:/^[0-9+\-\s]{10,15}$/'],
            'captcha' => Captcha::rules('register'),
            'website_url' => [new Honeypot],
        ], app(RegistrationExtension::class)->rules());
    }

    /**
     * @return array<string, string>
     */
    public function attributes()
    {
        return app(RegistrationExtension::class)->attributes();
    }

    public function messages()
    {
        return [
            'customer.*.required' => trans('customer::customer.messages.required'),
            'customer.email.email' => trans('customer::customer.messages.invalid_email'),
            'customer.email.unique' => trans('customer::customer.messages.email_unique'),
            'password.min' => trans('customer::customer.messages.invalid_password', ['password_length' => settings('customer', 'min_password_length'), 'max_password_length' => settings('customer', 'max_password_length')]),
            'password.regex' => trans('customer::customer.messages.invalid_password', ['password_length' => settings('customer', 'min_password_length'), 'max_password_length' => settings('customer', 'max_password_length')]),
            'password.max' => trans('customer::customer.messages.invalid_password', ['password_length' => settings('customer', 'min_password_length'), 'max_password_length' => settings('customer', 'max_password_length')]),
        ];
    }
}
