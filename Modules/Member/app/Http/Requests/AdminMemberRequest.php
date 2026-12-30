<?php

namespace Modules\Member\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Member\Support\ProfileRules;

/**
 * Add and edit of a member by an admin. Fields are posted as `member[...]` and `family[n][...]`,
 * dates in the admin datepicker format.
 */
class AdminMemberRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $format = config('core.encrypt.php_datepicker_format');
        $rules = [];

        foreach (ProfileRules::member($format) as $field => $fieldRules) {
            $rules['member.'.$field] = $fieldRules;
        }

        $min = (int) settings('customer', 'min_password_length', 8) ?: 8;
        $max = (int) settings('customer', 'max_password_length', 64) ?: 64;

        $rules['member.status'] = ['nullable', Rule::in([config('core.enabled'), config('core.disabled')])];
        // Numbered by the Trust, so members can never set it themselves.
        $rules['member.family_number'] = ['nullable', 'integer', 'min:1', 'max:999999'];
        $rules['member.password'] = ['nullable', 'confirmed', 'min:'.$min, 'max:'.$max];

        if ($this->isMethod('post')) {
            $rules['member.email'] = ['required', 'email:rfc', 'max:191'];
            $rules['send_password_link'] = ['nullable', 'boolean'];
        }

        foreach (ProfileRules::family($format) as $field => $fieldRules) {
            $rules['family.*.'.$field] = $fieldRules;
        }
        // An empty "new" row is ignored, so name and relationship go together instead of being required.
        $rules['family.*.name'] = ['nullable', 'required_with:family.*.relationship', 'string', 'max:150'];
        $rules['family.*.relationship'] = ['nullable', 'required_with:family.*.name', Rule::in(config('member.relationships'))];
        $rules['family.*.id'] = ['nullable', 'integer'];

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];
        foreach (ProfileRules::attributes() as $field => $label) {
            $attributes['member.'.$field] = $label;
            $attributes['family.*.'.$field] = $label;
        }

        return $attributes + ['member.email' => 'email', 'member.password' => 'password'];
    }
}
