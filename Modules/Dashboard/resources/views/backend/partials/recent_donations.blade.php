<div class="card dash-card">
  <div class="card-body">
    <div class="dash-card__head">
      <h4 class="card-title mb-0">{{ trans('dashboard::dashboard.titles.recent_donations') }}</h4>
      <a href="{{ route('admin.donation.index', updateUrlParams()).'?status='.config('donation.status.verified') }}" class="dash-card__link">
        {{ trans('dashboard::dashboard.labels.view_all') }} <i class="mdi mdi-chevron-right"></i>
      </a>
    </div>
    <div class="table-responsive">
      <table class="table dash-table">
        <thead>
          <tr>
            <th>{{ trans('dashboard::dashboard.labels.verified_on') }}</th>
            <th>{{ trans('dashboard::dashboard.labels.donor') }}</th>
            <th>{{ trans('dashboard::dashboard.labels.amount') }}</th>
            <th>{{ trans('dashboard::dashboard.labels.method') }}</th>
            <th>{{ trans('dashboard::dashboard.labels.receipt_no') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($recentDonations as $donation)
          <tr>
            <td>{{ $donation->verified_at?->timezone(config('donation.timezone'))->format('d M Y') }}</td>
            <td><a href="{{ route('admin.donation.view', updateUrlParams(['id' => $donation->id])) }}">{{ $donation->donor_name }}</a></td>
            <td>{{ format_inr((float) $donation->amount) }}</td>
            <td>{{ $donation->payment_method_label }}</td>
            <td>{{ $donation->receipt_no }}</td>
          </tr>
          @empty
          <tr>
            <td colspan="5" class="dash-empty">{{ trans('dashboard::dashboard.messages.no_records') }}</td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
