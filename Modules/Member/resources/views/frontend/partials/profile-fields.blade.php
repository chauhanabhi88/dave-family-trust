{{-- Profile inputs shared by registration and My Account. $values: current values; $required: gender is mandatory. --}}
@php
    $values ??= [];
    $required ??= false;
    $genders = collect(config('member.genders'))->map(fn ($code) => trans('member::member.genders.'.$code))->all();
    $maritalStatuses = \Modules\Member\Models\MemberFamily::maritalStatusOptions();
    $label = fn (string $field) => trans('member::member.labels.'.$field);
@endphp
<fieldset class="grid gap-5 sm:grid-cols-2">
    <legend class="mb-4 text-lg font-extrabold text-primary">{{ trans('member::frontend.account.personal') }}</legend>
    <x-theme::frontend.form.select name="gender" :label="$label('gender')" :options="$genders" :value="$values['gender'] ?? null"
        :placeholder="trans('member::frontend.account.select')" :required="$required" />
    <x-theme::frontend.form.input name="date_of_birth" type="date" :label="$label('date_of_birth')" :value="$values['date_of_birth'] ?? null"
        :help="trans('member::frontend.account.date_of_birth_help')" max="{{ now()->subDay()->toDateString() }}" min="1900-01-02" />
    <x-theme::frontend.form.select name="marital_status" :label="$label('marital_status')" :options="$maritalStatuses" :value="$values['marital_status'] ?? null"
        :placeholder="trans('member::frontend.account.select')" />
    <x-theme::frontend.form.input name="gotra" :label="$label('gotra')" :value="$values['gotra'] ?? null" maxlength="100" />
</fieldset>

<fieldset class="grid gap-5 sm:grid-cols-2">
    <legend class="mb-4 text-lg font-extrabold text-primary">{{ trans('member::frontend.account.address') }}</legend>
    <div class="sm:col-span-2">
        <x-theme::frontend.form.textarea name="home_address" :label="$label('home_address')" :value="$values['home_address'] ?? null" rows="3" maxlength="500" />
    </div>
    <x-theme::frontend.form.input name="alternate_mobile" type="tel" :label="$label('alternate_mobile')" :value="$values['alternate_mobile'] ?? null" maxlength="15" />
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
