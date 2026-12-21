@php
    // updateUrlParams() drops keys, so the filters are added after the address.
    $grid = fn (string $route, array $filters) => route($route, updateUrlParams()).'?'.http_build_query($filters);
    $pending = config('member.change_request.status.pending');
@endphp

@if ($approvals !== null || $contactsUnread !== null || $suggestionsUnread !== null || $newRegistrations !== null)
<div class="row dash-stats">
  @if ($approvals !== null)
    @include('dashboard::backend.partials.tile', [
        'label' => trans('dashboard::dashboard.labels.pending_registrations'),
        'value' => number_format($approvals['registrations']),
        'meta' => trans('dashboard::dashboard.labels.unverified', ['count' => $approvals['registrations_unverified']]),
        'icon' => 'mdi mdi-account-clock', 'color' => $approvals['registrations'] > 0 ? 'warning' : 'primary',
        'url' => $grid('admin.member_change.index', ['status' => $pending, 'type' => config('member.change_request.type.registration')]),
    ])
    @include('dashboard::backend.partials.tile', [
        'label' => trans('dashboard::dashboard.labels.pending_updates'),
        'value' => number_format($approvals['updates']),
        'icon' => 'mdi mdi-account-edit', 'color' => $approvals['updates'] > 0 ? 'warning' : 'primary',
        'url' => $grid('admin.member_change.index', ['status' => $pending, 'type' => config('member.change_request.type.update')]),
    ])
  @endif
  @if ($contactsUnread !== null)
    @include('dashboard::backend.partials.tile', [
        'label' => trans('dashboard::dashboard.labels.new_enquiries'),
        'value' => number_format($contactsUnread),
        'icon' => 'mdi mdi-email-alert', 'color' => 'success',
        'url' => $grid('admin.contact.index', ['is_read' => config('core.no')]),
    ])
  @endif
  @if ($suggestionsUnread !== null)
    @include('dashboard::backend.partials.tile', [
        'label' => trans('dashboard::dashboard.labels.new_suggestions'),
        'value' => number_format($suggestionsUnread),
        'icon' => 'mdi mdi-lightbulb-on', 'color' => 'success',
        'url' => $grid('admin.suggestion.index', ['is_read' => config('core.no')]),
    ])
  @endif
  @if ($newRegistrations !== null)
    @include('dashboard::backend.partials.tile', [
        'label' => trans('dashboard::dashboard.labels.new_registrations'),
        'value' => number_format($newRegistrations),
        'icon' => 'mdi mdi-account-plus', 'color' => 'info',
        'url' => $grid('admin.member.index', ['registered_from' => today()->subDays(30)->format(config('core.encrypt.php_datepicker_format'))]),
    ])
  @endif
</div>
@endif
