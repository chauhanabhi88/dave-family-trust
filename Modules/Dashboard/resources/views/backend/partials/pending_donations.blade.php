<div class="card dash-card">
  <div class="card-body">
    <div class="dash-card__head">
      <h4 class="card-title mb-0">{{ trans('dashboard::dashboard.titles.latest_submissions') }}</h4>
      <a href="{{ route('admin.donation.index', updateUrlParams()) }}" class="dash-card__link">
        {{ trans('dashboard::dashboard.labels.view_all') }} <i class="mdi mdi-chevron-right"></i>
      </a>
    </div>
    <div class="table-responsive">
      <table class="table dash-table">
        <thead>
          <tr>
            <th>{{ trans('dashboard::dashboard.labels.submitted_at') }}</th>
            <th>{{ trans('dashboard::dashboard.labels.donor') }}</th>
            <th>{{ trans('dashboard::dashboard.labels.amount') }}</th>
            <th>{{ trans('dashboard::dashboard.labels.payment_date') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($latestSubmissions as $donation)
          <tr>
            <td>{{ $donation->created_at?->timezone(config('donation.timezone'))->format('d M, H:i') }}</td>
            <td>
              <a href="{{ route('admin.donation.view', updateUrlParams(['id' => $donation->id])) }}">{{ $donation->donor_name }}</a>
              @if ($donation->duplicates()->exists())
              <span class="badge badge-danger">{{ trans('dashboard::dashboard.labels.possible_duplicate') }}</span>
              @endif
            </td>
            <td>{{ format_inr((float) $donation->amount) }}</td>
            <td>{{ $donation->payment_date?->format('d M Y') }}</td>
          </tr>
          @empty
          <tr>
            <td colspan="4" class="dash-empty">{{ trans('dashboard::dashboard.messages.no_records') }}</td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
