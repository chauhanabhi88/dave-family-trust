@php
    $grid = fn (array $filters) => route('admin.donation.index', updateUrlParams()).'?'.http_build_query($filters);
@endphp

@if ($pendingDonations !== null || $donationFigures !== null)
<div class="row dash-stats">
  @if ($pendingDonations !== null)
    @include('dashboard::backend.partials.tile', [
        'label' => trans('dashboard::dashboard.labels.awaiting_verification'),
        'value' => number_format($pendingDonations),
        'icon' => 'mdi mdi-clock-alert', 'color' => $pendingDonations > 0 ? 'warning' : 'primary',
        'url' => $grid(['status' => config('donation.status.pending')]),
    ])
  @endif
  @if ($donationFigures !== null)
    @php
        $now = now(config('donation.timezone'));
        $format = config('core.encrypt.php_datepicker_format');
        $verified = config('donation.status.verified');
        $yearStart = $now->month >= 4 ? $now->year : $now->year - 1;
        $periods = [
            'today' => ['verified_today', ['verified_from' => $now->format($format), 'verified_to' => $now->format($format)]],
            'month' => ['verified_month', ['verified_from' => $now->copy()->startOfMonth()->format($format), 'verified_to' => $now->format($format)]],
            'year' => ['verified_year', [
                'payment_from' => $now->copy()->setDate($yearStart, 4, 1)->format($format),
                'payment_to' => $now->copy()->setDate($yearStart + 1, 3, 31)->format($format),
            ]],
        ];
    @endphp
    @foreach ($periods as $period => [$label, $filters])
      @include('dashboard::backend.partials.tile', [
          'label' => trans('dashboard::dashboard.labels.'.$label),
          'value' => format_inr($donationFigures[$period]['amount']),
          'meta' => trans('dashboard::dashboard.labels.donation_count', ['count' => $donationFigures[$period]['count']]),
          'icon' => 'mdi mdi-currency-inr', 'color' => 'success',
          'url' => $grid(['status' => $verified] + $filters),
      ])
    @endforeach
  @endif
</div>
@endif
