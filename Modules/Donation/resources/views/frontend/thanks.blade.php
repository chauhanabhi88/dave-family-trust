@extends('theme::layouts.frontend.app')

@section('title', trans('donation::frontend.titles.thanks'))
@section('noindex', '1')

@section('content')
    <x-theme::frontend.page-header :title="trans('donation::frontend.titles.thanks')" :breadcrumbs="[['Home', '/'], [trans('donation::frontend.titles.donate'), route('donation.index')], [trans('donation::frontend.titles.thanks')]]" />

    <div class="container-site py-10">
        <div class="mx-auto max-w-2xl rounded-2xl border border-border bg-surface p-8 text-center">
            <h2 class="text-2xl text-primary">{{ trans('donation::frontend.thanks.heading', ['name' => $donation->first_name]) }}</h2>
            <p class="mt-4 text-lg font-semibold text-text">{{ trans('donation::frontend.thanks.reference', ['reference' => $donation->reference]) }}</p>
            <p class="mt-2 text-text-muted">{{ trans('donation::frontend.thanks.body', ['email' => $donation->masked_email]) }}</p>
            <dl class="mx-auto mt-6 grid max-w-sm grid-cols-2 gap-4 rounded-xl bg-surface-subtle p-4">
                <div>
                    <dt class="text-xs font-bold uppercase tracking-[0.08em] text-text-subtle">{{ trans('donation::frontend.thanks.amount') }}</dt>
                    <dd class="text-lg font-bold text-text">{{ format_inr((float) $donation->amount) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-[0.08em] text-text-subtle">{{ trans('donation::frontend.thanks.date') }}</dt>
                    <dd class="text-lg font-bold text-text">{{ $donation->payment_date->format('d M Y') }}</dd>
                </div>
            </dl>
            <a href="{{ url('/') }}" class="mt-8 inline-flex min-h-[48px] items-center rounded-lg bg-primary px-6 font-bold text-white hover:bg-primary-ink">{{ trans('donation::frontend.thanks.home') }}</a>
        </div>
    </div>
@endsection
