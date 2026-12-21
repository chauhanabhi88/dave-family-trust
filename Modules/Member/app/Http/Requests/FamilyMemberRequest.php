<?php

namespace Modules\Member\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Member\Support\ProfileRules;

class FamilyMemberRequest extends FormRequest
{
    /** Errors stay with the form that was submitted: the page has one per family member. */
    protected $errorBag = 'family';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ProfileRules::family();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ProfileRules::attributes();
    }
}
