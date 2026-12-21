@php
    $langPath = config("{$module}.{$entity}.lang_path");
    $displayMassDeleteCheckbox = auth()->user()->can("admin.{$entity}.mass_delete");
@endphp
{{ formStart(null, 'POST', "admin.{$entity}.filters", updateUrlParams(), ['id' => 'search_frm']) }}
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
                    @can("admin.{$entity}.mass_delete")
                        <td>{{ normalCheckbox('selectedCategory[]', '', $errors, $model->id, ['class' => 'select-item', 'data-id' => $model->id, 'grid' => true]) }}</td>
                    @endcan
                    @foreach ($columns as $column)
                        @continue($column['checkbox_checked'] == 0)
                        @include("{$module}::backend.{$entity}.partials.cells", ['columnCode' => $column['code']])
                    @endforeach
                    <td class="sticky-action">
                        @includeIf("{$module}::backend.{$entity}.partials.actions")
                        @can("admin.{$entity}.edit")
                            <button type="button" onclick="setLocation('{{ route("admin.{$entity}.edit", updateUrlParams([$model->id])) }}');" class="btn"><span data-placement="right" data-toggle="tooltip" title="{{ trans('core::core.labels.edit') }}"><i class="fas fa-edit"></i></span></button>
                        @endcan
                        @can("admin.{$entity}.delete")
                            <button type="button" class="btn" data-toggle="modal" data-target="#modal-delete-confirmation" data-action-target="{{ route("admin.{$entity}.delete", updateUrlParams([$model->id])) }}"><span data-placement="right" data-toggle="tooltip" title="{{ trans('core::core.labels.delete') }}"><i class="fas fa-trash"></i></span></button>
                        @endcan
                        @can("admin.{$entity}.edit")
                            <span data-placement="right" data-toggle="tooltip" title="{{ $statusOptions[$model->status] ?? '' }}">
                                <label class="switch">
                                    <input type="checkbox" class="status" data-id="{{ $model->id }}" {{ $model->status == config('core.enabled') ? 'checked' : '' }}>
                                    <span class="slider round"></span>
                                </label>
                            </span>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td align="center" colspan="12">{{ trans('core::core.messages.no_records') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ formEnd() }}
