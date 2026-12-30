@extends('theme::layouts.frontend.app')

@section('title', trans('member::frontend.titles.edit_profile'))
@section('noindex', '1')

@section('content')
    @include('member::frontend.partials.account-header', ['title' => trans('member::frontend.titles.edit_profile'), 'showPendingNotice' => true])

    <div class="container-site py-8">
        <x-theme::frontend.card class="mx-auto max-w-3xl">
            <form method="POST" action="{{ route('member.account.profile.update', updateUrlParams()) }}" enctype="multipart/form-data" class="flex flex-col gap-8">
                @csrf
                @method('PUT')

                <fieldset class="grid gap-5 sm:grid-cols-2">
                    <legend class="mb-4 text-lg font-extrabold text-primary">{{ trans('customer::customer.auth.account') }}</legend>
                    <x-theme::frontend.form.input name="first_name" :label="trans('customer::customer.auth.first_name')" :value="$values['first_name']" required maxlength="100" />
                    <x-theme::frontend.form.input name="middle_name" :label="trans('customer::customer.auth.middle_name')" :value="$values['middle_name']" maxlength="100" />
                    <x-theme::frontend.form.input name="last_name" :label="trans('customer::customer.auth.last_name')" :value="$values['last_name']" required maxlength="100" />
                    <x-theme::frontend.form.input name="contact_number" type="tel" :label="trans('customer::customer.auth.mobile')" :value="$values['contact_number']" required maxlength="15" />
                    <x-theme::frontend.form.input name="email_readonly" type="email" :label="trans('customer::customer.auth.email')" :value="$profile->customer->email" :help="trans('member::frontend.account.email_help')" readonly disabled />
                </fieldset>

                <div class="flex flex-wrap items-start gap-5">
                    <x-theme::frontend.avatar :src="$photoUrl" :name="$values['first_name'].' '.$values['last_name']" :size="96" />
                    <div class="min-w-0 flex-1">
                        <x-theme::frontend.form.file name="photo" :label="trans('member::member.labels.photo')" accept="image/jpeg,image/png,image/webp" :max-mb="2" :help="trans('member::frontend.account.photo_help')" />
                        @if ($photoUrl)
                            <label class="mt-3 flex items-center gap-2 text-sm font-medium text-text-muted">
                                <input type="checkbox" name="remove_photo" value="1" class="size-4" @checked(old('remove_photo'))>
                                {{ trans('member::frontend.account.remove_photo') }}
                            </label>
                        @endif
                    </div>
                </div>

                @include('member::frontend.partials.profile-fields', ['values' => $values])

                <div class="flex flex-wrap gap-3">
                    <x-theme::frontend.button type="submit" size="lg">{{ trans('member::frontend.account.save') }}</x-theme::frontend.button>
                    <x-theme::frontend.button variant="outline" size="lg" :href="route('member.account.index', updateUrlParams())">{{ trans('member::frontend.account.cancel') }}</x-theme::frontend.button>
                </div>
            </form>
        </x-theme::frontend.card>
    </div>
@endsection
