@extends('theme::layouts.backend.master')

@section('title')
{{ trans('member::member.titles.view') }}
@endsection

@php
    $name = $customer->full_name;
    $snapshot = app(\Modules\Member\Services\ProfileSnapshot::class);
    $live = $snapshot->live($profile);
@endphp

@section('content-header')
<div class="page-title-header row d-none d-sm-flex">
    <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-6">
            <h4 class="page-title">{{ $name }}</h4>
        </div>
        <div class="col-sm-6 btn-right">
            <div class="float-right">
                <a class="btn btn-secondary btn-fw" href="{{ route('admin.member.index', updateUrlParams()) }}">{{ trans('core::core.buttons.back') }}</a>
                @can('admin.member.edit')
                    <a class="btn btn-primary btn-fw" href="{{ route('admin.member.edit', updateUrlParams([$profile->id])) }}">{{ trans('core::core.labels.edit') }}</a>
                @endcan
            </div>
        </div>
    </div>
</div>
@stop

@section('content')
<div class="card card-info card-outline">
    <div class="card-body">
        <ul class="nav nav-tabs" role="tablist">
            @foreach (trans('member::member.tabs') as $tab => $label)
                <li class="nav-item">
                    <a class="nav-link {{ $loop->first ? 'active' : '' }}" data-toggle="tab" href="#tab-{{ $tab }}" role="tab">{{ $label }}</a>
                </li>
            @endforeach
        </ul>
        <div class="tab-content pt-3">
            <div class="tab-pane fade show active" id="tab-profile" role="tabpanel">
                @if ($profile->thumb_url)
                    <img src="{{ $profile->thumb_url }}" alt="{{ $name }}" width="120" height="120" class="mb-3" style="object-fit:cover">
                @endif
                <table class="table table-bordered table-sm">
                    <tr><th style="width:220px">{{ trans('member::member.labels.family_number') }}</th><td>{{ $profile->family_number }}</td></tr>
                    @foreach ($live as $field => $value)
                        <tr>
                            <th style="width:220px">{{ trans('member::member.labels.'.$field) }}</th>
                            <td>{!! nl2br(e($snapshot->display($field, $value))) !!}</td>
                        </tr>
                    @endforeach
                    <tr><th>{{ trans('member::member.labels.age') }}</th><td>{{ $profile->age }}</td></tr>
                </table>
            </div>

            <div class="tab-pane fade" id="tab-family" role="tabpanel">
                @if ($profile->family->isEmpty())
                    <p>{{ trans('member::member.messages.no_family') }}</p>
                @else
                    <table class="table table-bordered table-sm">
                        <tr>
                            <th>{{ trans('member::member.labels.photo') }}</th>
                            <th>{{ trans('member::member.labels.name') }}</th>
                            <th>{{ trans('member::member.labels.relationship') }}</th>
                            <th>{{ trans('member::member.labels.age') }}</th>
                            <th>{{ trans('member::member.labels.marital_status') }}</th>
                            <th>{{ trans('member::member.labels.education') }}</th>
                            <th>{{ trans('member::member.labels.occupation') }}</th>
                        </tr>
                        @foreach ($profile->family as $relative)
                            <tr>
                                <td><x-theme::frontend.avatar :src="$relative->thumb_url" :name="$relative->name" :size="44" /></td>
                                <td>{{ $relative->name }}</td>
                                <td>{{ $relative->relationship_label }}</td>
                                <td>{{ $relative->age }}</td>
                                <td>{{ \Modules\Member\Models\MemberFamily::maritalStatusLabelFor($relative->marital_status) }}</td>
                                <td>{{ $relative->education }}</td>
                                <td>{{ $relative->occupation }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </div>

            <div class="tab-pane fade" id="tab-requests" role="tabpanel">
                @if ($profile->changeRequests->isEmpty())
                    <p>{{ trans('member::member.messages.no_requests') }}</p>
                @else
                    <table class="table table-bordered table-sm">
                        <tr>
                            @foreach (['type', 'status', 'submitted_at', 'reviewed_by', 'reviewed_at', 'note'] as $column)
                                <th>{{ trans('member::member_change.labels.'.$column) }}</th>
                            @endforeach
                            <th></th>
                        </tr>
                        @foreach ($profile->changeRequests as $change)
                            <tr>
                                <td>{{ trans('member::member_change.types.'.$change->type) }}</td>
                                <td>{{ trans('member::member_change.statuses.'.$change->status) }}</td>
                                <td>{{ $change->submitted_at ? getFormatedDate($change->submitted_at, getGridDateFormat()) : '' }}</td>
                                <td>{{ $change->reviewer?->name }}</td>
                                <td>{{ $change->reviewed_at ? getFormatedDate($change->reviewed_at, getGridDateFormat()) : '' }}</td>
                                <td>{{ $change->admin_note }}</td>
                                <td>
                                    @can('admin.member_change.review')
                                        @if ($change->isPending())
                                            <a href="{{ route('admin.member_change.review', updateUrlParams([$change->id])) }}">{{ trans('member::member_change.buttons.review') }}</a>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </div>

            <div class="tab-pane fade" id="tab-account" role="tabpanel">
                <table class="table table-bordered table-sm">
                    <tr><th style="width:220px">{{ trans('member::member.labels.email') }}</th><td>{{ $customer->email }}</td></tr>
                    <tr><th>{{ trans('member::member.labels.username') }}</th><td>{{ $customer->username }}</td></tr>
                    <tr><th>{{ trans('member::member.labels.verified_at') }}</th><td>{{ $customer->email_verified_at ? getFormatedDate($customer->email_verified_at, getGridDateFormat()) : trans('member::member.messages.never') }}</td></tr>
                    <tr><th>{{ trans('member::member.labels.approval_status') }}</th><td>{{ trans('member::member.approval.'.$profile->approval_status) }}</td></tr>
                    <tr><th>{{ trans('member::member.labels.registered_at') }}</th><td>{{ getFormatedDate($customer->created_at, getGridDateFormat()) }}</td></tr>
                    <tr><th>{{ trans('member::member.labels.last_login') }}</th><td>{{ $lastLogin ? getFormatedDate($lastLogin, getGridDateFormat()) : trans('member::member.messages.never') }}</td></tr>
                </table>
                @can('admin.member.edit')
                    @if (! $customer->email_verified_at)
                        {{ formStart(null, 'POST', 'admin.member.resend_verification', updateUrlParams([$profile->id])) }}
                        <button type="submit" class="btn btn-secondary">{{ trans('member::member.buttons.resend') }}</button>
                        {{ formEnd() }}
                    @endif
                @endcan
            </div>
        </div>
    </div>
</div>
@stop
