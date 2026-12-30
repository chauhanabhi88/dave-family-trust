@extends('theme::layouts.backend.master')

@section('title')
{{ trans('member::member_change.titles.review') }}
@endsection

@php
    $name = $customer->full_name;
    $registration = $change->isRegistration();
    $unverified = ! $customer->email_verified_at
        && (int) settings('customer', 'email_verification', config('customer.email_verification.yes')) !== (int) config('customer.email_verification.no');
    // A key the request does not carry is not being changed.
    $describe = fn (array $data) => collect([
        $data['name'] ?? null,
        \Modules\Member\Models\MemberFamily::relationshipLabelFor($data['relationship'] ?? null),
        ! empty($data['date_of_birth']) ? \Carbon\Carbon::parse($data['date_of_birth'])->format('d-m-Y') : null,
        \Modules\Member\Models\MemberFamily::maritalStatusLabelFor($data['marital_status'] ?? null),
        $data['education'] ?? null,
        $data['occupation'] ?? null,
    ])->filter()->implode(' · ');
    $untouched = fn ($member) => $member?->only(\Modules\Member\Services\ProfileSnapshot::FAMILY_OPTIONAL_FIELDS) ?? [];
    $filled = collect($rows)->filter(fn ($row) => $registration ? $row['proposed'] !== '' : $row['changed']);
@endphp

@section('content-header')
<div class="page-title-header row d-none d-sm-flex">
    <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-7">
            <h4 class="page-title">
                {{ $name }}
                <span class="badge badge-{{ $registration ? 'warning' : 'info' }} ml-2">{{ trans('member::member_change.types.'.$change->type) }}</span>
                <span class="badge badge-secondary ml-1">{{ trans('member::member_change.statuses.'.$change->status) }}</span>
            </h4>
        </div>
        <div class="col-sm-5 btn-right">
            <div class="float-right">
                <a class="btn btn-secondary btn-fw" href="{{ route('admin.member_change.index', updateUrlParams()) }}">{{ trans('member::member_change.buttons.back') }}</a>
                @can('admin.member.view')
                    <a class="btn btn-secondary btn-fw" href="{{ route('admin.member.view', updateUrlParams([$profile->id])) }}">{{ trans('member::member_change.buttons.member') }}</a>
                @endcan
            </div>
        </div>
    </div>
</div>
@stop

@section('content')
<div class="card card-info card-outline">
    <div class="card-body">
        @if ($registration)
            <h5>{{ trans('member::member_change.review.account') }}</h5>
            <table class="table table-bordered table-sm">
                <tr><th style="width:220px">{{ trans('member::member.labels.email') }}</th><td>{{ $customer->email }}</td></tr>
                <tr><th>{{ trans('member::member.labels.mobile') }}</th><td>{{ $customer->contact_number }}</td></tr>
                <tr><th>{{ trans('member::member.labels.email_verified') }}</th><td>{{ $customer->email_verified_at ? getFormatedDate($customer->email_verified_at, getGridDateFormat()) : '—' }}</td></tr>
                <tr><th>{{ trans('member::member.labels.registered_at') }}</th><td>{{ getFormatedDate($customer->created_at, getGridDateFormat()) }}</td></tr>
            </table>
            @can('admin.member.edit')
                @if (! $customer->email_verified_at && $change->isPending())
                    {{ formStart(null, 'POST', 'admin.member.resend_verification', updateUrlParams([$profile->id])) }}
                    <button type="submit" class="btn btn-secondary mb-3">{{ trans('member::member.buttons.resend') }}</button>
                    {{ formEnd() }}
                @endif
            @endcan
        @endif

        @if ($newPhoto || $removesPhoto)
            <h5>{{ trans('member::member_change.review.photo') }}</h5>
            <div class="d-flex mb-3">
                <div class="mr-4 text-center">
                    <div class="small text-muted">{{ trans('member::member_change.labels.current') }}</div>
                    <x-theme::frontend.avatar :src="$profile->thumb_url" :name="$name" :size="140" />
                </div>
                <div class="text-center">
                    <div class="small text-muted">{{ trans('member::member_change.labels.proposed') }}</div>
                    <x-theme::frontend.avatar :src="$newPhoto" :name="$name" :size="140" />
                </div>
            </div>
        @endif

        @if ($filled->isNotEmpty())
            <h5>{{ trans($registration ? 'member::member_change.review.submitted_details' : 'member::member_change.review.changes') }}</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <tr>
                        <th style="width:220px">{{ trans('member::member_change.labels.field') }}</th>
                        @if (! $registration)<th>{{ trans('member::member_change.labels.current') }}</th>@endif
                        <th>{{ trans('member::member_change.labels.proposed') }}</th>
                    </tr>
                    @foreach ($filled as $row)
                        <tr>
                            <th>{{ $row['label'] }}</th>
                            @if (! $registration)<td>{!! nl2br(e($row['current'])) !!}</td>@endif
                            <td class="{{ $registration ? '' : 'table-warning' }}">{!! nl2br(e($row['proposed'])) !!}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif

        @if ($family->isNotEmpty())
            <h5>{{ trans('member::member_change.review.family') }}</h5>
            <table class="table table-bordered table-sm">
                <tr>
                    <th></th>
                    <th>{{ trans('member::member_change.labels.current') }}</th>
                    <th>{{ trans('member::member_change.labels.proposed') }}</th>
                </tr>
                @foreach ($family as $item)
                    <tr class="table-{{ ['create' => 'success', 'update' => 'warning', 'delete' => 'danger'][$item['action']] }}">
                        <th style="width:220px">{{ trans('member::member_change.actions.'.$item['action']) }}</th>
                        <td>
                            @if ($item['current'])
                                <x-theme::frontend.avatar :src="$item['current']->thumb_url" :name="$item['current']->name" :size="44" />
                                {{ $describe(['date_of_birth' => $item['current']->date_of_birth?->format('Y-m-d')] + $item['current']->only(\Modules\Member\Services\ProfileSnapshot::FAMILY_FIELDS)) }}
                            @endif
                        </td>
                        <td>
                            @if ($item['action'] !== 'delete')
                                @if ($item['photo'])
                                    <x-theme::frontend.avatar :src="$item['photo']" :name="$item['proposed']['name']" :size="44" />
                                @endif
                                {{ $describe($item['proposed'] + $untouched($item['current'])) }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif

        @if ($change->admin_note)
            <div class="alert alert-secondary"><strong>{{ trans('member::member_change.labels.note') }}:</strong> {{ $change->admin_note }}</div>
        @endif

        @can('admin.member_change.approve')
            @if ($change->isPending())
                <hr>
                @if ($registration && $unverified)
                    <div class="alert alert-warning">{{ trans('member::member_change.review.unverified') }}</div>
                @endif
                <div class="d-flex flex-wrap align-items-center">
                    {{ formStart(null, 'POST', 'admin.member_change.approve', updateUrlParams([$change->id]), ['id' => 'approve_form']) }}
                    @if ($registration && $unverified)
                        <label class="mr-3 mb-0"><input type="checkbox" name="verified_override" value="1" id="verified_override"> {{ trans('member::member_change.review.override') }}</label>
                    @endif
                    <button type="submit" class="btn btn-success btn-fw" id="approve-button" @disabled($registration && $unverified)>{{ trans('member::member_change.buttons.approve') }}</button>
                    {{ formEnd() }}
                    <button type="button" class="btn btn-danger btn-fw ml-3" data-toggle="modal" data-target="#reject-modal">{{ trans('member::member_change.buttons.reject') }}</button>
                </div>

                <div class="modal fade" id="reject-modal" tabindex="-1" role="dialog" aria-labelledby="reject-title" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            {{ formStart(null, 'POST', 'admin.member_change.reject', updateUrlParams([$change->id])) }}
                            <div class="modal-header">
                                <h5 class="modal-title" id="reject-title">{{ trans('member::member_change.buttons.reject') }}</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            </div>
                            <div class="modal-body">
                                <label for="note">{{ trans('member::member_change.labels.reason') }} *</label>
                                <textarea name="note" id="note" class="form-control @error('note') is-invalid @enderror" rows="4" maxlength="1000" required>{{ old('note') }}</textarea>
                                @error('note')<label class="error">{{ $message }}</label>@enderror
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ trans('core::core.buttons.cancel') }}</button>
                                <button type="submit" class="btn btn-danger">{{ trans('member::member_change.buttons.confirm_reject') }}</button>
                            </div>
                            {{ formEnd() }}
                        </div>
                    </div>
                </div>
            @endif
        @endcan
    </div>
</div>
@stop

@push('js-stack')
<script type="text/javascript">
    jQuery(document).ready(function() {
        jQuery('#verified_override').on('change', function() {
            if (this.checked && ! window.confirm(@json(trans('member::member_change.review.confirm_override')))) {
                this.checked = false;
            }
            jQuery('#approve-button').prop('disabled', ! this.checked);
        });
    });
</script>
@endpush
