<?php

namespace Modules\Member\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Member\Support\ProfileRules;

class AccountProfileRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ProfileRules::member((string) $this->input('country_code'));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ProfileRules::attributes();
    }
}
