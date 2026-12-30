@extends('theme::layouts.frontend.app')

@section('title', trans('customer::customer.auth.login_title'))
@section('noindex', '1')

@section('content')
    <x-theme::frontend.page-header :title="trans('customer::customer.auth.login_title')" :breadcrumbs="[['Home', '/'], [trans('customer::customer.auth.login')]]" />

    <div class="container-site py-10">
        <x-theme::frontend.card class="mx-auto max-w-md">
            <form method="POST" action="{{ route('customer.loginpost', updateUrlParams(['type' => config('core.route_type')])) }}" class="flex flex-col gap-5">
                @csrf
                <x-theme::frontend.form.input name="email" type="text" :label="trans('customer::customer.auth.login_identifier')" autocomplete="username" required />
                @include('customer::frontend.partials.password-field', ['name' => 'password', 'label' => trans('customer::customer.auth.password'), 'autocomplete' => 'current-password'])
                <label class="flex items-center gap-2 text-sm font-medium text-text-muted">
                    <input type="checkbox" name="remember" value="1" class="size-4" @checked(old('remember'))>
                    {{ trans('customer::customer.auth.remember') }}
                </label>
                <x-theme::frontend.button type="submit" size="lg">{{ trans('customer::customer.auth.login') }}</x-theme::frontend.button>
            </form>

            @if (session('login_reason') === 'not_verified' && str_contains((string) old('email'), '@') && Route::has('member.verification.resend'))
                <form method="POST" action="{{ route('member.verification.resend', updateUrlParams()) }}" class="mt-4">
                    @csrf
                    <input type="hidden" name="email" value="{{ old('email') }}">
                    <x-theme::frontend.button type="submit" variant="outline" class="w-full">{{ trans('customer::customer.auth.resend') }}</x-theme::frontend.button>
                </form>
            @endif

            <p class="mt-6 flex flex-wrap justify-between gap-3 text-sm font-semibold">
                <a href="{{ route('customer.forgot', updateUrlParams(['type' => config('core.route_type')])) }}" class="text-accent-ink hover:underline">{{ trans('customer::customer.auth.forgot_link') }}</a>
                <a href="{{ route('customer.signup', updateUrlParams(['type' => config('core.route_type')])) }}" class="text-accent-ink hover:underline">{{ trans('customer::customer.auth.register_link') }}</a>
            </p>
        </x-theme::frontend.card>
    </div>
@endsection
