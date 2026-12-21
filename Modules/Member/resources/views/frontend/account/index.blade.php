@extends('theme::layouts.frontend.app')

@section('title', trans('member::frontend.titles.my_account'))
@section('noindex', '1')

@section('content')
    @include('member::frontend.partials.account-header', ['title' => trans('member::frontend.titles.my_account')])

    <div class="container-site grid gap-6 py-8 lg:grid-cols-[1fr_320px]">
        <x-theme::frontend.card>
            <div class="flex flex-wrap items-center gap-4">
                <x-theme::frontend.avatar :src="$profile->thumb_url" :name="$profile->customer->first_name.' '.$profile->customer->last_name" :size="72" />
                <div>
                    <h2 class="text-xl">{{ trans('member::frontend.account.welcome', ['name' => $profile->customer->first_name]) }}</h2>
                    <p class="text-sm text-text-muted">{{ $profile->customer->email }}</p>
                </div>
            </div>

            <div class="mt-6 rounded-2xl border border-border p-5">
                @if ($pending)
                    <x-theme::frontend.badge tone="warning">{{ trans('member::frontend.account.status_pending') }}</x-theme::frontend.badge>
                    <p class="mt-3 text-text-muted">{{ trans('member::frontend.account.status_pending_text', ['date' => $pending->submitted_at?->format('d M Y')]) }}</p>
                @elseif ($rejected)
                    <x-theme::frontend.badge tone="danger">{{ trans('member::frontend.account.status_rejected') }}</x-theme::frontend.badge>
                    <p class="mt-3 text-text-muted">{{ $rejected->admin_note }}</p>
                    <x-theme::frontend.button variant="outline" :href="route('member.account.profile', updateUrlParams())" class="mt-4">{{ trans('member::frontend.account.edit_resubmit') }}</x-theme::frontend.button>
                @else
                    <x-theme::frontend.badge tone="success">{{ trans('member::frontend.account.status_live') }}</x-theme::frontend.badge>
                    <p class="mt-3 text-text-muted">{{ trans('member::frontend.account.status_live_text') }}</p>
                @endif
                <p class="mt-3">
                    <a href="{{ route('member.profile', updateUrlParams([$profile->slug])) }}" class="font-semibold text-accent-ink hover:underline">{{ trans('member::frontend.account.view_profile') }}</a>
                </p>
            </div>
        </x-theme::frontend.card>

        <nav aria-label="{{ trans('member::frontend.titles.my_account') }}" class="flex flex-col gap-3">
            <x-theme::frontend.button :href="route('member.account.profile', updateUrlParams())">{{ trans('member::frontend.titles.edit_profile') }}</x-theme::frontend.button>
            <x-theme::frontend.button variant="outline" :href="route('member.account.family', updateUrlParams())">{{ trans('member::frontend.titles.family') }}</x-theme::frontend.button>
            <x-theme::frontend.button variant="outline" :href="route('customer.change-password', updateUrlParams())">{{ trans('member::frontend.titles.change_password') }}</x-theme::frontend.button>
            @if (Route::has('donation.index'))
                <x-theme::frontend.button variant="accent" :href="route('donation.index', updateUrlParams())">{{ trans('member::frontend.account.donate') }}</x-theme::frontend.button>
            @endif
            <form method="POST" action="{{ route('customer.logout', updateUrlParams()) }}">
                @csrf
                <x-theme::frontend.button type="submit" variant="ghost" class="w-full">{{ trans('member::frontend.account.logout') }}</x-theme::frontend.button>
            </form>
        </nav>
    </div>
@endsection
