@extends('theme::layouts.frontend.app')

@section('title', trans('customer::customer.auth.forgot_title'))
@section('noindex', '1')

@section('content')
    <x-theme::frontend.page-header :title="trans('customer::customer.auth.forgot_title')" :breadcrumbs="[['Home', '/'], [trans('customer::customer.auth.forgot_title')]]" />

    <div class="container-site py-10">
        <x-theme::frontend.card class="mx-auto max-w-md">
            <p class="mb-5 text-text-muted">{{ trans('customer::customer.auth.forgot_text') }}</p>
            <form method="POST" action="{{ route('customer.forgot.post', updateUrlParams(['type' => config('core.route_type')])) }}" class="flex flex-col gap-5">
                @csrf
                <x-theme::frontend.form.input name="email" type="email" :label="trans('customer::customer.auth.email')" autocomplete="email" required />
                <x-theme::frontend.honeypot />
                <x-theme::frontend.captcha form="forgot" />
                <x-theme::frontend.button type="submit" size="lg">{{ trans('customer::customer.auth.send_link') }}</x-theme::frontend.button>
            </form>
        </x-theme::frontend.card>
    </div>
@endsection
