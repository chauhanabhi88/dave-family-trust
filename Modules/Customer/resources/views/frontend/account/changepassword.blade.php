@extends('theme::layouts.frontend.app')

@section('title', trans('customer::customer.auth.change_title'))
@section('noindex', '1')

@section('content')
    <x-theme::frontend.page-header :title="trans('customer::customer.auth.change_title')" :breadcrumbs="[['Home', '/'], [trans('customer::customer.auth.change_title')]]" />

    <div class="container-site py-10">
        <x-theme::frontend.card class="mx-auto max-w-md">
            <form method="POST" action="{{ route('customer.update-password', updateUrlParams()) }}" class="flex flex-col gap-5" x-data="{ password: '' }">
                @csrf
                @include('customer::frontend.partials.password-field', ['name' => 'old_password', 'label' => trans('customer::customer.auth.current_password'), 'autocomplete' => 'current-password'])
                @include('customer::frontend.partials.password-field', ['name' => 'password', 'label' => trans('customer::customer.auth.new_password'), 'model' => 'password'])
                @include('customer::frontend.partials.password-rules')
                @include('customer::frontend.partials.password-field', ['name' => 'password_confirmation', 'label' => trans('customer::customer.auth.confirm_new_password')])
                <x-theme::frontend.button type="submit" size="lg">{{ trans('customer::customer.auth.save_password') }}</x-theme::frontend.button>
            </form>
        </x-theme::frontend.card>
    </div>
@endsection
