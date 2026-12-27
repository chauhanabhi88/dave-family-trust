@extends('theme::layouts.backend.master')

@php
    $ist = config('donation.timezone');
    $badges = ['pending' => 'warning', 'verified' => 'success', 'rejected' => 'danger', 'refunded' => 'secondary'];
    $when = fn ($value) => $value?->timezone($ist)->format('d M Y H:i');
    $yesNo = fn (int $value) => $value === (int) config('core.yes') ? trans('core::core.labels.yes') : trans('core::core.labels.no');
    $route = fn (string $name) => route('admin.donation.'.$name, updateUrlParams([$donation->id]));
    $label = fn (string $key) => trans('donation::donation.labels.'.$key);
@endphp

@section('title')
{{ trans('donation::donation.titles.view', ['reference' => $donation->reference]) }}
@endsection

@section('content-header')
<div class="card">
    <div class="card-body">
        <div class="page-title-header row d-none d-sm-flex">
            <div class="page-header col-sm-12 d-flex pb-4 pt-2">
                <div class="col-sm-8">
                    <h4 class="page-title">
                        {{ trans('donation::donation.titles.view', ['reference' => $donation->reference]) }}
                        <span class="badge badge-{{ $badges[$donation->status_key] }}">{{ $donation->status_label }}</span>
                    </h4>
                </div>
                <div class="col-sm-4 btn-right">
                    <div class="float-right">
                        <button type="button" class="btn btn-secondary btn-fw" onclick="setLocation('{{ route('admin.donation.index', updateUrlParams()) }}')">{{ trans('donation::donation.buttons.back') }}</button>
                    </div>
                </div>
            </div>
        </div>
@stop

@section('content')
        @include('donation::backend.partials.banner')

        <div class="row">
            <div class="col-lg-5">
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title">{{ $label('screenshot') }}</h3></div>
                    <div class="card-body text-center">
                        <a href="{{ $route('screenshot') }}" target="_blank" rel="noopener" title="{{ trans('donation::donation.view.open_screenshot') }}">
                            <img src="{{ $route('screenshot') }}" alt="{{ $label('screenshot') }}" class="img-fluid border" style="max-height: 640px">
                        </a>
                    </div>
                </div>
                @if ($donation->donor_photo_path)
                    <div class="card">
                        <div class="card-header"><h3 class="card-title">{{ $label('donor_photo') }}</h3></div>
                        <div class="card-body"><img src="{{ $route('donor_photo') }}" alt="{{ $label('donor_photo') }}" class="img-fluid border" style="max-height: 240px"></div>
                    </div>
                @endif
            </div>

            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ trans('donation::donation.view.details') }}</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <tbody>
                                <tr><th style="width: 35%">{{ $label('amount') }}</th><td class="h5">{{ format_inr((float) $donation->amount) }}</td></tr>
                                @if ($donation->amount_corrected_from !== null)
                                    <tr><th>{{ $label('corrected_from') }}</th><td>{{ format_inr((float) $donation->amount_corrected_from) }}</td></tr>
                                @endif
                                <tr><th>{{ $label('payment_date') }}</th><td>{{ $donation->payment_date->format('d M Y') }}</td></tr>
                                <tr><th>{{ $label('payment_method') }}</th><td>{{ $donation->payment_method_label }}</td></tr>
                                @if ($donation->upi_reference)
                                    <tr><th>{{ $label('upi_reference') }}</th><td><code>{{ $donation->upi_reference }}</code></td></tr>
                                @endif
                                @if ($donation->receipt_no)
                                    <tr><th>{{ $label('receipt_no') }}</th><td>{{ $donation->receipt_no }}</td></tr>
                                    <tr><th>{{ $label('receipt_emailed_at') }}</th><td>{{ $when($donation->receipt_emailed_at) ?? '—' }}</td></tr>
                                @endif
                                <tr><th>{{ $label('donor_name') }}</th><td>{{ $donation->donor_name }}</td></tr>
                                <tr><th>{{ $label('donor_email') }}</th><td>{{ $donation->donor_email }}</td></tr>
                                <tr><th>{{ $label('donor_phone') }}</th><td>{{ $donation->donor_phone }}</td></tr>
                                <tr><th>{{ $label('donor_address') }}</th><td>{{ $donation->donor_address ?? '—' }}</td></tr>
                                <tr><th>{{ $label('message') }}</th><td style="white-space: pre-line">{{ $donation->donor_message ?? '—' }}</td></tr>
                                <tr><th>{{ $label('consent') }}</th><td>{{ $yesNo($donation->consent_show_name) }}</td></tr>
                                <tr><th>{{ $label('consent_amount') }}</th><td>{{ $yesNo($donation->consent_show_amount) }}</td></tr>
                                <tr><th>{{ $label('created_at') }}</th><td>{{ $when($donation->created_at) }}</td></tr>
                                <tr><th>{{ $label('ip_address') }}</th><td>{{ $donation->ip_address ?? '—' }}</td></tr>
                                @if ($donation->rejection_reason)
                                    <tr><th>{{ $label('rejection_reason') }}</th><td>{{ $donation->rejection_reason }}</td></tr>
                                @endif
                                @if ($donation->refund_note)
                                    <tr><th>{{ $label('refund_note') }}</th><td>{{ $donation->refund_note }}</td></tr>
                                @endif
                                @if ($donation->admin_note)
                                    <tr><th>{{ $label('admin_note') }}</th><td style="white-space: pre-line">{{ $donation->admin_note }}</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($duplicates->isNotEmpty())
                    <div class="alert alert-warning">
                        <strong>⚠ {{ trans('donation::donation.view.duplicates') }}</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($duplicates as $other)
                                <li><a href="{{ route('admin.donation.view', updateUrlParams([$other->id])) }}" class="alert-link">{{ $other->reference }}</a> — {{ $other->donor_name }}, {{ format_inr((float) $other->amount) }}, {{ $other->payment_date->format('d M Y') }}, {{ $other->status_label }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($donation->isPending())
                    @include('donation::backend.donation.partials.pending-actions')
                @else
                    @include('donation::backend.donation.partials.other-actions')
                @endif

                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ trans('donation::donation.view.timeline') }}</h3></div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">{{ $when($donation->created_at) }} — {{ trans('donation::donation.view.submitted') }}</li>
                        @foreach ($timeline as $entry)
                            <li class="list-group-item">{{ $when($entry->created_at) }} — {{ \Illuminate\Support\Str::after($entry->message, $donation->reference.': ') }}@if ($admins->has($entry->admin_id)) <span class="text-muted">({{ $admins[$entry->admin_id]->name }})</span>@endif</li>
                        @endforeach
                        @if ($donation->receipt_emailed_at)
                            <li class="list-group-item">{{ $when($donation->receipt_emailed_at) }} — {{ trans('donation::donation.view.receipt_sent', ['count' => $donation->receipt_email_count]) }}</li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@push('js-stack')
<script type="text/javascript">
    jQuery(function () {
        if (typeof initDatePicker === 'function') {
            initDatePicker("{{ config('core.encrypt.datepicker_format') }}");
        }
        jQuery('#publish_story').on('change', function () {
            jQuery('#story-panel').toggle(this.checked);
        }).trigger('change');
        // One click, one request.
        jQuery('form.donation-action').on('submit', function () {
            jQuery(this).find('button[type="submit"]').prop('disabled', true);
        });
    });
</script>
@endpush
