{{-- Add form ($member null) or edit form of one family member. --}}
@php
    use Modules\Member\Models\MemberFamily;

    $key = $member['key'] ?? 'new';
    // Old input and errors belong only to the form that was submitted.
    $submitted = old('_family') === $key;
    $value = fn (string $field) => $submitted ? old($field) : ($member[$field] ?? '');
    $input = 'block min-h-[48px] w-full rounded-md border border-border-strong bg-surface px-3.5 text-base text-text';
    $labelClass = 'mb-1.5 block text-sm font-bold text-text-strong';
@endphp
<form method="POST" action="{{ $member ? route('member.account.family.update', updateUrlParams([$key])) : route('member.account.family.store', updateUrlParams()) }}" enctype="multipart/form-data" class="grid gap-5 sm:grid-cols-2">
    @csrf
    @if ($member)
        @method('PUT')
    @endif
    <input type="hidden" name="_family" value="{{ $key }}">

    @if ($submitted && $errors->family->any())
        <ul role="alert" class="rounded-md border border-danger/30 bg-danger-soft px-4 py-3 text-sm font-medium text-danger sm:col-span-2">
            @foreach ($errors->family->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    <div>
        <label for="name-{{ $key }}" class="{{ $labelClass }}">{{ trans('member::member.labels.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
        <input type="text" name="name" id="name-{{ $key }}" value="{{ $value('name') }}" required maxlength="150" class="{{ $input }}">
    </div>
    <div>
        <label for="relationship-{{ $key }}" class="{{ $labelClass }}">{{ trans('member::member.labels.relationship') }} <span class="text-danger" aria-hidden="true">*</span></label>
        <select name="relationship" id="relationship-{{ $key }}" required class="{{ $input }}">
            <option value="">{{ trans('member::frontend.account.select') }}</option>
            @foreach (MemberFamily::relationshipOptions() as $code => $text)
                <option value="{{ $code }}" @selected($value('relationship') === $code)>{{ $text }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="dob-{{ $key }}" class="{{ $labelClass }}">{{ trans('member::member.labels.date_of_birth') }}</label>
        <input type="date" name="date_of_birth" id="dob-{{ $key }}" value="{{ $value('date_of_birth') }}" min="1900-01-02" max="{{ now()->toDateString() }}" class="{{ $input }}">
    </div>
    <div>
        <label for="marital-{{ $key }}" class="{{ $labelClass }}">{{ trans('member::member.labels.marital_status') }}</label>
        <select name="marital_status" id="marital-{{ $key }}" class="{{ $input }}">
            <option value="">{{ trans('member::frontend.account.select') }}</option>
            @foreach (MemberFamily::maritalStatusOptions() as $code => $text)
                <option value="{{ $code }}" @selected((string) $value('marital_status') === (string) $code)>{{ $text }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="education-{{ $key }}" class="{{ $labelClass }}">{{ trans('member::member.labels.education') }}</label>
        <input type="text" name="education" id="education-{{ $key }}" value="{{ $value('education') }}" maxlength="150" class="{{ $input }}">
    </div>
    <div>
        <label for="occupation-{{ $key }}" class="{{ $labelClass }}">{{ trans('member::member.labels.occupation') }}</label>
        <input type="text" name="occupation" id="occupation-{{ $key }}" value="{{ $value('occupation') }}" maxlength="150" class="{{ $input }}">
    </div>
    <div>
        <label for="photo-{{ $key }}" class="{{ $labelClass }}">{{ trans('member::member.labels.photo') }}</label>
        <input type="file" name="photo" id="photo-{{ $key }}" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-md border border-dashed border-border-strong bg-surface-subtle p-2.5 text-sm">
        @if ($member && $member['photo_url'])
            <label class="mt-2 flex items-center gap-2 text-sm font-medium text-text-muted">
                <input type="checkbox" name="remove_photo" value="1" class="size-4"> {{ trans('member::frontend.account.remove_family_photo') }}
            </label>
        @endif
    </div>
    <div class="sm:col-span-2">
        <x-theme::frontend.button type="submit">{{ trans($member ? 'member::frontend.account.save' : 'member::frontend.account.add') }}</x-theme::frontend.button>
    </div>
</form>
