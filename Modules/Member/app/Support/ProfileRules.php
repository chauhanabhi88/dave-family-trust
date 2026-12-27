<?php

namespace Modules\Member\Support;

use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Modules\Member\Services\ProfileSnapshot;

/**
 * Validation shared by registration, My Account and the admin forms. The website uses native
 * date inputs (Y-m-d); the admin uses the datepicker (d-m-Y).
 */
class ProfileRules
{
    public const PHONE = '/^[0-9+\-\s]{10,15}$/';

    public const BUSINESS_PHONE = '/^[0-9+\-\s]{6,20}$/';

    /**
     * Profile fields asked for at signup; Customer already validates name, email and mobile.
     *
     * @return array<string, mixed>
     */
    public static function registration(): array
    {
        $rules = self::profile('Y-m-d');
        $rules['gender'] = ['required', Rule::in(array_keys(config('member.genders')))];
        $rules['photo'] = self::photo();

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    public static function member(string $dateFormat = 'Y-m-d'): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'contact_number' => ['required', 'regex:'.self::PHONE],
            'photo' => self::photo(),
            'remove_photo' => ['nullable', 'boolean'],
        ] + self::profile($dateFormat);
    }

    /**
     * @return array<string, mixed>
     */
    public static function family(string $dateFormat = 'Y-m-d'): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'relationship' => ['required', Rule::in(config('member.relationships'))],
            'marital_status' => ['nullable', Rule::in(array_keys(config('member.marital_statuses')))],
            'education' => ['nullable', 'string', 'max:150'],
            'occupation' => ['nullable', 'string', 'max:150'],
            'date_of_birth' => ['nullable', 'date_format:'.$dateFormat, 'before_or_equal:'.now()->format($dateFormat), 'after:'.self::earliest($dateFormat)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('member.photo.max_kb')],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Keep the validated profile values, with blanks as null and dates as Y-m-d.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function values(array $validated, string $dateFormat = 'Y-m-d'): array
    {
        $fields = array_merge(ProfileSnapshot::CUSTOMER_FIELDS, ProfileSnapshot::PROFILE_FIELDS);
        $values = [];

        foreach ($fields as $field) {
            if (! array_key_exists($field, $validated)) {
                continue;
            }
            $value = $validated[$field] === '' ? null : $validated[$field];

            if ($value !== null && $field === 'date_of_birth') {
                $value = Carbon::createFromFormat($dateFormat, $value)->format('Y-m-d');
            }
            // Every profile field is plain text; tags are never wanted.
            $values[$field] = is_string($value) ? strip_tags($value) : $value;
        }

        return $values;
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return collect(array_merge(ProfileSnapshot::CUSTOMER_FIELDS, ProfileSnapshot::PROFILE_FIELDS, ['photo', 'name', 'relationship', 'family_number']))
            ->mapWithKeys(fn (string $field) => [$field => mb_strtolower(trans('member::member.labels.'.$field))])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private static function profile(string $dateFormat): array
    {
        return [
            'gender' => ['nullable', Rule::in(array_keys(config('member.genders')))],
            'date_of_birth' => ['nullable', 'date_format:'.$dateFormat, 'before:'.now()->format($dateFormat), 'after:'.self::earliest($dateFormat)],
            'marital_status' => ['nullable', Rule::in(array_keys(config('member.marital_statuses')))],
            'gotra' => ['nullable', 'string', 'max:100'],
            'home_address' => ['nullable', 'string', 'max:500'],
            'alternate_mobile' => ['nullable', 'regex:'.self::PHONE],
            'education' => ['nullable', 'string', 'max:150'],
            'occupation' => ['nullable', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:150'],
            'employer_name' => ['nullable', 'string', 'max:150'],
            'business_address' => ['nullable', 'string', 'max:500'],
            'business_phone' => ['nullable', 'regex:'.self::BUSINESS_PHONE],
            'about_me' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return list<string>
     */
    private static function photo(): array
    {
        $min = config('member.photo.min_dimension');

        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('member.photo.max_kb'), "dimensions:min_width={$min},min_height={$min}"];
    }

    private static function earliest(string $dateFormat): string
    {
        return Carbon::create(1900, 1, 1)->format($dateFormat);
    }
}
