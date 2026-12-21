<div class="col-xl col-lg-4 col-md-6 col-sm-6 grid-margin stretch-card">
  <a class="card dash-stat dash-stat--{{ $color }}" href="{{ $url }}">
    <div class="card-body">
      <div class="dash-stat__icon"><i class="{{ $icon }}"></i></div>
      <div class="dash-stat__body">
        <h5 class="dash-stat__label">{{ $label }}</h5>
        <h2 class="dash-stat__count">{{ $value }}</h2>
        <span class="dash-stat__meta">{{ $meta ?? '' }}</span>
      </div>
    </div>
  </a>
</div>
