@extends('theme::layouts.frontend.app')

@section('title', trans('customer::customer.auth.register_title'))
@section('noindex', '1')

@section('content')
    <x-theme::frontend.page-header :title="trans('customer::customer.auth.register_title')" :breadcrumbs="[['Home', '/'], [trans('customer::customer.auth.register')]]" />

    <div class="container-site py-10">
        <x-theme::frontend.card class="mx-auto max-w-3xl">
            <form method="POST" action="{{ route('customer.signuppost', updateUrlParams(['type' => config('core.route_type')])) }}" enctype="multipart/form-data" class="flex flex-col gap-8">
                @csrf
                <fieldset class="grid gap-5 sm:grid-cols-2">
                    <legend class="mb-4 text-lg font-extrabold text-primary">{{ trans('customer::customer.auth.account') }}</legend>
                    <x-theme::frontend.form.input name="first_name" :label="trans('customer::customer.auth.first_name')" autocomplete="given-name" maxlength="100" required />
                    <x-theme::frontend.form.input name="middle_name" :label="trans('customer::customer.auth.middle_name')" autocomplete="additional-name" maxlength="100" />
                    <x-theme::frontend.form.input name="last_name" :label="trans('customer::customer.auth.last_name')" autocomplete="family-name" maxlength="100" required />
                    <x-theme::frontend.form.input name="email" type="email" :label="trans('customer::customer.auth.email')" autocomplete="email" required />
                    <x-theme::frontend.form.input name="contact_number" type="tel" :label="trans('customer::customer.auth.mobile')" autocomplete="tel" maxlength="15" required />
                    @include('customer::frontend.partials.password-field', ['name' => 'password', 'label' => trans('customer::customer.auth.password')])
                    @include('customer::frontend.partials.password-field', ['name' => 'password_confirmation', 'label' => trans('customer::customer.auth.confirm_password')])
                </fieldset>

                @includeIf('member::frontend.partials.register-profile-fields')

                <x-theme::frontend.honeypot />
                <x-theme::frontend.captcha form="register" />

                @if (Route::has('member.directory'))
                    <p class="rounded-md border border-border bg-primary-soft px-4 py-3 text-[15px] font-medium text-primary">{{ trans('customer::customer.auth.approval_note') }}</p>
                @endif

                <x-theme::frontend.button type="submit" size="lg">{{ trans('customer::customer.auth.register') }}</x-theme::frontend.button>
            </form>

            <p class="mt-6 text-sm font-semibold">
                <a href="{{ route('customer.login', updateUrlParams(['type' => config('core.route_type')])) }}" class="text-accent-ink hover:underline">{{ trans('customer::customer.auth.login_link') }}</a>
            </p>
        </x-theme::frontend.card>
    </div>
@endsection
