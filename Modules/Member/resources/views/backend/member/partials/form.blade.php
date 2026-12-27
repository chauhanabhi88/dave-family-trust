@php
    use Modules\Member\Models\MemberFamily;

    $date = fn ($value) => $value?->format('d-m-Y');
    $genders = ['' => trans('member::member.form.select')] + collect(config('member.genders'))->map(fn ($code) => trans('member::member.genders.'.$code))->all();
    $maritalStatuses = ['' => trans('member::member.form.select')] + MemberFamily::maritalStatusOptions();
    $rows = old('family', $profile ? $profile->family->map(fn ($relative) => [
        'id' => $relative->id,
        'name' => $relative->name,
        'relationship' => $relative->relationship,
        'date_of_birth' => $date($relative->date_of_birth),
        'marital_status' => $relative->marital_status,
        'education' => $relative->education,
        'occupation' => $relative->occupation,
        'thumb' => $relative->thumb_url,
    ])->all() : []);
    $text = fn (string $field, int $max, string $class = 'form-control') => normalText("member[{$field}]", "member::member.labels.{$field}", $errors, $profile->{$field} ?? null, ['class' => $class, 'maxlength' => $max]);
@endphp

<div class="row">
    <div class="col-md-6">
        {{ normalText('member[first_name]', 'member::member.labels.first_name', $errors, $customer->first_name ?? null, ['class' => 'form-control required', 'maxlength' => 100]) }}
        {{ normalText('member[middle_name]', 'member::member.labels.middle_name', $errors, $customer->middle_name ?? null, ['class' => 'form-control', 'maxlength' => 100]) }}
        {{ normalText('member[last_name]', 'member::member.labels.last_name', $errors, $customer->last_name ?? null, ['class' => 'form-control required', 'maxlength' => 100]) }}
        @if ($customer)
            <div class="form-group"><label>{{ trans('member::member.labels.email') }}</label><input type="email" class="form-control" value="{{ $customer->email }}" disabled></div>
            <div class="form-group"><label>{{ trans('member::member.labels.username') }}</label><input type="text" class="form-control" value="{{ $customer->username }}" disabled></div>
        @else
            {{ normalInputOfType('email', 'member[email]', 'member::member.labels.email', $errors, null, ['class' => 'form-control required', 'maxlength' => 191]) }}
        @endif
        {{ normalText('member[contact_number]', 'member::member.labels.mobile', $errors, $customer->contact_number ?? null, ['class' => 'form-control required', 'maxlength' => 15]) }}

        <div class="form-group">
            <label for="member_password">{{ trans('member::member.labels.password') }}</label>
            <input type="password" name="member[password]" id="member_password" class="form-control @error('member.password') is-invalid @enderror" autocomplete="new-password">
            <small class="form-text text-muted">{{ trans($customer ? 'member::member.form.password_help' : 'member::member.form.password_create_help') }}</small>
            @error('member.password')<label class="error">{{ $message }}</label>@enderror
        </div>
        <div class="form-group">
            <label for="member_password_confirmation">{{ trans('member::member.labels.password_confirmation') }}</label>
            <input type="password" name="member[password_confirmation]" id="member_password_confirmation" class="form-control" autocomplete="new-password">
        </div>

        @if (! $profile || $profile->approved_at)
            {{ normalSelect('member[status]', 'member::member.labels.account_status', $errors, [config('core.enabled') => trans('member::member.account.active'), config('core.disabled') => trans('member::member.account.inactive')], $customer->status ?? config('core.enabled'), ['class' => 'custom-select']) }}
        @endif

        <div class="form-group">
            <label for="member_photo">{{ trans('member::member.labels.photo') }}</label>
            <input type="file" name="member[photo]" id="member_photo" class="form-control-file" accept="image/jpeg,image/png,image/webp">
            @error('member.photo')<label class="error">{{ $message }}</label>@enderror
            @if ($profile && $profile->thumb_url)
                <div class="mt-2 d-flex align-items-center">
                    <img src="{{ $profile->thumb_url }}" alt="" width="100" height="100" style="object-fit:cover">
                    <label class="ml-3 mb-0"><input type="checkbox" name="member[remove_photo]" value="1"> {{ trans('member::member.form.remove_photo') }}</label>
                </div>
            @endif
        </div>
    </div>

    <div class="col-md-6">
        {{ normalSelect('member[gender]', 'member::member.labels.gender', $errors, $genders, $profile->gender ?? null, ['class' => 'custom-select']) }}
        {{ normalText('member[date_of_birth]', 'member::member.labels.date_of_birth', $errors, $date($profile->date_of_birth ?? null), ['class' => 'form-control jquery-datepicker']) }}
        {{ normalSelect('member[marital_status]', 'member::member.labels.marital_status', $errors, $maritalStatuses, $profile->marital_status ?? null, ['class' => 'custom-select']) }}
        {{ normalText('member[family_number]', 'member::member.labels.family_number', $errors, $profile->family_number ?? null, ['class' => 'form-control', 'maxlength' => 6]) }}
        {{ $text('gotra', 100) }}
        {{ $text('alternate_mobile', 15) }}
        <div class="form-group">
            <label for="member_home_address">{{ trans('member::member.labels.home_address') }}</label>
            <textarea name="member[home_address]" id="member_home_address" class="form-control" rows="3" maxlength="500">{{ old('member.home_address', $profile->home_address ?? '') }}</textarea>
            @error('member.home_address')<label class="error">{{ $message }}</label>@enderror
        </div>
    </div>

    <div class="col-md-6">
        {{ $text('education', 150) }}
        {{ $text('occupation', 150) }}
        {{ $text('designation', 150) }}
        {{ $text('employer_name', 150) }}
        {{ $text('business_phone', 20) }}
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="member_business_address">{{ trans('member::member.labels.business_address') }}</label>
            <textarea name="member[business_address]" id="member_business_address" class="form-control" rows="3" maxlength="500">{{ old('member.business_address', $profile->business_address ?? '') }}</textarea>
            @error('member.business_address')<label class="error">{{ $message }}</label>@enderror
        </div>
        <div class="form-group">
            <label for="member_about_me">{{ trans('member::member.labels.about_me') }}</label>
            <textarea name="member[about_me]" id="member_about_me" class="form-control" rows="6" maxlength="2000">{{ old('member.about_me', $profile->about_me ?? '') }}</textarea>
            @error('member.about_me')<label class="error">{{ $message }}</label>@enderror
        </div>
    </div>
</div>

<hr>
<h5 class="mt-4 mb-3">{{ trans('member::member.labels.family') }}</h5>
@if ($errors->has('family.*'))
    <div class="alert alert-danger">
        @foreach ($errors->get('family.*') as $messages)
            @foreach ($messages as $message)<div>{{ $message }}</div>@endforeach
        @endforeach
    </div>
@endif
<div class="table-responsive mb-3">
    <table class="table table-bordered mb-0" id="family-table">
        <thead>
            <tr>
                <th>{{ trans('member::member.labels.name') }}</th>
                <th>{{ trans('member::member.labels.relationship') }}</th>
                <th>{{ trans('member::member.labels.date_of_birth') }}</th>
                <th>{{ trans('member::member.labels.marital_status') }}</th>
                <th>{{ trans('member::member.labels.education') }}</th>
                <th>{{ trans('member::member.labels.occupation') }}</th>
                <th>{{ trans('member::member.labels.photo') }}</th>
                <th>{{ trans('member::member.form.remove_family') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach (array_values($rows) as $index => $row)
                @include('member::backend.member.partials.family-row', ['index' => $index, 'row' => $row])
            @endforeach
        </tbody>
    </table>
</div>
<button type="button" class="btn btn-secondary mb-3" id="add-family">{{ trans('member::member.form.add_family') }}</button>
<template id="family-template">
    @include('member::backend.member.partials.family-row', ['index' => '__INDEX__', 'row' => []])
</template>

@push('js-stack')
<script type="text/javascript">
    jQuery(document).ready(function() {
        var next = jQuery('#family-table tbody tr').length;
        jQuery('#add-family').on('click', function() {
            jQuery('#family-table tbody').append(jQuery('#family-template').html().replace(/__INDEX__/g, next++));
            jQuery('#family-table tbody tr:last .family-date').datepicker({ dateFormat: 'dd-mm-yy', changeMonth: true, changeYear: true });
        });
        jQuery('.family-date', '#family-table').datepicker({ dateFormat: 'dd-mm-yy', changeMonth: true, changeYear: true });
    });
</script>
@endpush
