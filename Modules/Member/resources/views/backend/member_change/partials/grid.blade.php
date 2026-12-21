@php
    $langPath = config('member.member_change.lang_path');
    $displayMassDeleteCheckbox = false;
@endphp
{{ formStart(null, 'POST', 'admin.member_change.filters', updateUrlParams(), ['id' => 'search_frm']) }}
@include('core::partials.columns')
@include('core::partials.filters')

<div class="card-header">
    @include('core::partials.pagination')
</div>
<div class="card-body table-responsive">
    <table class="table table-bordered table-striped table-hover text-nowrap">
        <thead>
            <tr class="data-heading">
                @include('core::partials.sorting')
                <th data-sortable="false" class="sticky-action">{{ trans('core::core.titles.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($collection as $model)
                @php $customer = $model->profile->customer; @endphp
                <tr>
                    @foreach ($columns as $column)
                        @continue($column['checkbox_checked'] == 0)
                        @switch($column['code'])
                            @case('id')<td>{{ $model->id }}</td>@break
                            @case('name')<td>{{ $customer->first_name }} {{ $customer->last_name }}</td>@break
                            @case('email')<td>{{ $customer->email }}</td>@break
                            @case('type')<td><span class="badge badge-{{ $model->isRegistration() ? 'warning' : 'info' }}">{{ trans('member::member_change.types.'.$model->type) }}</span></td>@break
                            @case('changed_fields')<td class="text-wrap">@foreach ($model->changeLabels() as $label)<span class="badge badge-light border mr-1">{{ $label }}</span>@endforeach</td>@break
                            @case('email_verified')<td>{{ $customer->email_verified_at ? '✓' : '—' }}</td>@break
                            @case('submitted_at')<td>{{ $model->submitted_at ? getFormatedDate($model->submitted_at, getGridDateFormat()) : '' }}</td>@break
                            @case('status')<td>{{ trans('member::member_change.statuses.'.$model->status) }}</td>@break
                            @case('reviewed_by')<td>{{ $model->reviewer?->name }}</td>@break
                            @case('reviewed_at')<td>{{ $model->reviewed_at ? getFormatedDate($model->reviewed_at, getGridDateFormat()) : '' }}</td>@break
                            @default
                                <td></td>
                        @endswitch
                    @endforeach
                    <td class="sticky-action">
                        @can('admin.member_change.review')
                            <a href="{{ route('admin.member_change.review', updateUrlParams([$model->id])) }}" class="btn"><span data-placement="right" data-toggle="tooltip" title="{{ trans('member::member_change.buttons.review') }}"><i class="fas fa-search"></i></span></a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td align="center" colspan="12">{{ trans('member::member_change.messages.no_records') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ formEnd() }}
