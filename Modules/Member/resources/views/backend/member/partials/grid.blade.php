@php
    $langPath = config('member.member_profile.lang_path');
    $displayMassDeleteCheckbox = auth()->user()->can('admin.member.mass_delete');
@endphp
{{ formStart(null, 'POST', 'admin.member.filters', updateUrlParams(), ['id' => 'search_frm']) }}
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
                    @if ($displayMassDeleteCheckbox)
                        <td>{{ normalCheckbox('selectedCategory[]', '', $errors, $model->id, ['class' => 'select-item', 'data-id' => $model->id, 'grid' => true]) }}</td>
                    @endif
                    @foreach ($columns as $column)
                        @continue($column['checkbox_checked'] == 0)
                        @include('member::backend.member.partials.cells', ['columnCode' => $column['code']])
                    @endforeach
                    <td class="sticky-action">
                        @can('admin.member.view')
                            <a href="{{ route('admin.member.view', updateUrlParams([$model->id])) }}" class="btn"><span data-placement="right" data-toggle="tooltip" title="{{ trans('member::member.permissions.view') }}"><i class="fas fa-eye"></i></span></a>
                        @endcan
                        @can('admin.member.edit')
                            <a href="{{ route('admin.member.edit', updateUrlParams([$model->id])) }}" class="btn"><span data-placement="right" data-toggle="tooltip" title="{{ trans('core::core.labels.edit') }}"><i class="fas fa-edit"></i></span></a>
                        @endcan
                        @can('admin.member.delete')
                            <button type="button" class="btn" data-toggle="modal" data-target="#modal-delete-confirmation" data-action-target="{{ route('admin.member.delete', updateUrlParams([$model->id])) }}"><span data-placement="right" data-toggle="tooltip" title="{{ trans('core::core.labels.delete') }}"><i class="fas fa-trash"></i></span></button>
                        @endcan
                        @can('admin.member.edit')
                            @if ($model->approved_at)
                                <span data-placement="right" data-toggle="tooltip" title="{{ $model->customer->status == config('core.enabled') ? trans('member::member.account.active') : trans('member::member.account.inactive') }}">
                                    <label class="switch">
                                        <input type="checkbox" class="status" data-id="{{ $model->id }}" {{ $model->customer->status == config('core.enabled') ? 'checked' : '' }}>
                                        <span class="slider round"></span>
                                    </label>
                                </span>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td align="center" colspan="14">{{ trans('core::core.messages.no_records') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ formEnd() }}
