@if ($mismatch)
    <div class="alert alert-danger" role="alert">
        <i class="fas fa-exclamation-triangle mr-1"></i>{{ trans('donation::integrity.banner') }}
        @can('admin.donation.integrity')
            <a href="{{ route('admin.donation.integrity', updateUrlParams()) }}" class="alert-link">{{ trans('donation::integrity.banner_link') }}</a>
        @endcan
    </div>
@endif
