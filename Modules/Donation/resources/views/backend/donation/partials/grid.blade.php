@php
    $langPath = config('donation.donation.lang_path');
    $displayMassDeleteCheckbox = false;
    $ist = config('donation.timezone');
    $badges = ['pending' => 'warning', 'verified' => 'success', 'rejected' => 'danger', 'refunded' => 'secondary'];
@endphp
<div class="row mb-3">
    @foreach (['verified_count' => $totals['verified_count'], 'verified_amount' => format_inr($totals['verified_amount']), 'pending_count' => $totals['pending_count']] as $key => $value)
        <div class="col-sm-4">
            <div class="card card-outline card-info mb-0">
                <div class="card-body py-2">
                    <div class="text-muted small">{{ trans('donation::donation.totals.'.$key) }}</div>
                    <div class="h4 mb-0">{{ $value }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>
{{ formStart(null, 'POST', 'admin.donation.filters', updateUrlParams(), ['id' => 'search_frm']) }}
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
                <tr>
                    @foreach ($columns as $column)
                        @continue($column['checkbox_checked'] == 0)
                        @switch($column['code'])
                            @case('created_at')<td>{{ $model->created_at->timezone($ist)->format('d M Y H:i') }}</td>@break
                            @case('donor_name')<td>{{ wordWrapper($model->donor_name, false, 40) }}</td>@break
                            @case('amount')<td class="text-right">{{ format_inr((float) $model->amount) }}</td>@break
                            @case('payment_method')<td>{{ $model->payment_method_label }}</td>@break
                            @case('payment_date')<td>{{ $model->payment_date->format('d M Y') }}</td>@break
                            @case('status')<td><span class="badge badge-{{ $badges[$model->status_key] }}">{{ $model->status_label }}</span></td>@break
                            @case('duplicate')
                                <td>
                                    @if ($model->duplicate_count > 0)
                                        <span class="badge badge-warning" data-toggle="tooltip" title="{{ trans('donation::donation.view.duplicates') }}">⚠ {{ $model->duplicate_count }}</span>
                                    @endif
                                </td>
                                @break
                            @case('receipt_email_count')<td>{{ $model->receipt_email_count ? '✓ '.$model->receipt_email_count : '' }}</td>@break
                            @case('story')<td>{{ $model->story ? '✓' : '' }}</td>@break
                            @default<td>{{ $model->{$column['code']} }}</td>
                        @endswitch
                    @endforeach
                    <td class="sticky-action">
                        @can('admin.donation.view')
                            <button type="button" class="btn" onclick="setLocation('{{ route('admin.donation.view', updateUrlParams([$model->id])) }}');"><span data-placement="right" data-toggle="tooltip" title="{{ trans('donation::donation.buttons.open') }}"><i class="fas fa-eye"></i></span></button>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td align="center" colspan="15">{{ trans('core::core.messages.no_records') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ formEnd() }}
