{{-- Profile inputs shared by registration and My Account. $values: current values; $required: gender and city are mandatory. --}}
@php
    $values ??= [];
    $required ??= false;
    $locations = app(\Modules\Member\Support\LocationOptions::class);
    $countries = $locations->countries();
    $states = $locations->statesByCountry();
    $country = (string) old('country_code', $values['country_code'] ?? 'IN') ?: 'IN';
    $state = (string) old('state_code', $values['state_code'] ?? '');
    $genders = collect(config('member.genders'))->map(fn ($code) => trans('member::member.genders.'.$code))->all();
    $label = fn (string $field) => trans('member::member.labels.'.$field);
@endphp
<fieldset class="grid gap-5 sm:grid-cols-2">
    <legend class="mb-4 text-lg font-extrabold text-primary">{{ trans('member::frontend.account.personal') }}</legend>
    <x-theme::frontend.form.select name="gender" :label="$label('gender')" :options="$genders" :value="$values['gender'] ?? null"
        :placeholder="trans('member::frontend.account.select')" :required="$required" />
    <x-theme::frontend.form.input name="date_of_birth" type="date" :label="$label('date_of_birth')" :value="$values['date_of_birth'] ?? null"
        :help="trans('member::frontend.account.date_of_birth_help')" max="{{ now()->subDay()->toDateString() }}" min="1900-01-02" />
</fieldset>

<fieldset class="grid gap-5 sm:grid-cols-2"
    x-data="{ country: @js($country), state: @js($state), states: @js($states), get options() { return this.states[this.country] || []; } }">
    <legend class="mb-4 text-lg font-extrabold text-primary">{{ trans('member::frontend.account.address') }}</legend>
    <x-theme::frontend.form.input name="location" :label="$label('location')" :value="$values['location'] ?? null" maxlength="150" />
    <x-theme::frontend.form.input name="city" :label="$label('city')" :value="$values['city'] ?? null" :required="$required" maxlength="100" />
    <x-theme::frontend.form.select name="country_code" :label="$label('country_code')" :options="$countries" :value="$country" required
        x-model="country" x-on:change="state = ''" />
    <div x-show="options.length" x-cloak>
        <label for="state_code" class="mb-1.5 block text-sm font-bold text-text-strong">{{ $label('state_code') }}</label>
        <select name="state_code" id="state_code" x-model="state" :disabled="! options.length" class="block min-h-[48px] w-full rounded-md border border-border-strong bg-surface px-3 text-base text-text">
            <option value="">{{ trans('member::frontend.account.select') }}</option>
            <template x-for="option in options" :key="option.code">
                <option :value="option.code" x-text="option.name" :selected="option.code === state"></option>
            </template>
        </select>
        <x-theme::frontend.form.error name="state_code" />
    </div>
</fieldset>

<fieldset class="grid gap-5 sm:grid-cols-2">
    <legend class="mb-4 text-lg font-extrabold text-primary">{{ trans('member::frontend.account.work') }}</legend>
    <x-theme::frontend.form.input name="education" :label="$label('education')" :value="$values['education'] ?? null" maxlength="150" />
    <x-theme::frontend.form.input name="occupation" :label="$label('occupation')" :value="$values['occupation'] ?? null" maxlength="150" />
    <x-theme::frontend.form.input name="designation" :label="$label('designation')" :value="$values['designation'] ?? null" maxlength="150" />
    <x-theme::frontend.form.input name="employer_name" :label="$label('employer_name')" :value="$values['employer_name'] ?? null" maxlength="150" />
    <x-theme::frontend.form.input name="business_phone" type="tel" :label="$label('business_phone')" :value="$values['business_phone'] ?? null" maxlength="20" />
    <x-theme::frontend.form.textarea name="business_address" :label="$label('business_address')" :value="$values['business_address'] ?? null" rows="3" maxlength="500" />
</fieldset>

<fieldset>
    <legend class="mb-4 text-lg font-extrabold text-primary">{{ trans('member::frontend.account.about') }}</legend>
    <x-theme::frontend.form.textarea name="about_me" :label="$label('about_me')" :value="$values['about_me'] ?? null" maxlength="2000" />
</fieldset>
