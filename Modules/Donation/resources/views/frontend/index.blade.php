@extends('theme::layouts.frontend.app')

@section('title', trans('donation::frontend.titles.donate'))
@section('description', $intro !== '' ? \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($intro), 155) : trans('donation::frontend.description'))
{{-- The donation photo, never a QR code. --}}
@if ($donationImage)
    @section('seo_image', $donationImage)
@endif

@section('content')
    <x-theme::frontend.page-header :title="trans('donation::frontend.titles.donate')" :breadcrumbs="[['Home', '/'], [trans('donation::frontend.titles.donate')]]" />

    @php($config = ['minimum' => $minimum, 'maxFileMb' => $screenshotMaxMb, 'amount' => (string) old('amount', ''), 'method' => (string) old('payment_method', config('donation.payment_methods.upi'))])
    <div class="container-site flex flex-col gap-8 py-10" x-data="donationForm(@js($config))">
        @if ($intro !== '' || $donationImage)
            <div class="grid items-center gap-6 {{ $donationImage && $intro !== '' ? 'lg:grid-cols-2' : '' }}">
                @if ($intro !== '')
                    <p class="whitespace-pre-line text-lg text-text-muted">{{ $intro }}</p>
                @endif
                @if ($donationImage)
                    <img src="{{ $donationImage }}" alt="" class="max-h-72 w-full rounded-2xl border border-border object-cover">
                @endif
            </div>
        @endif

        @if ($blocked)
            <div role="alert" class="rounded-2xl border border-warning/40 bg-warning-soft px-6 py-5 text-lg font-semibold text-warning">
                {{ $officePhone !== '' ? trans('donation::frontend.fail_closed_phone', ['phone' => $officePhone]) : trans('donation::frontend.fail_closed') }}
            </div>
        @elseif ($upi || $bank)
            <div class="grid items-start gap-6 {{ $upi && $bank ? 'lg:grid-cols-2' : '' }}">
                @if ($upi)
                    @include('donation::frontend.partials.upi-card')
                @endif
                @if ($bank)
                    <section aria-labelledby="bank-heading" class="rounded-2xl border border-border bg-surface p-6">
                        <h2 id="bank-heading" class="text-2xl text-primary">{{ trans('donation::frontend.bank.heading') }}</h2>
                        <div class="mt-5 flex flex-col gap-3">
                            @foreach ($bank as $label => $row)
                                <x-theme::frontend.copy-field :label="$label" :value="$row['value']" :mono="$row['mono']" />
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        @endif

        @if (! $blocked && $instructions !== '')
            <p class="whitespace-pre-line rounded-2xl border border-border bg-surface-subtle px-6 py-4 text-text-muted">{{ $instructions }}</p>
        @endif

        @include('donation::frontend.partials.form')
    </div>
@endsection
