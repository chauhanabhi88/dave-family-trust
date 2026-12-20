@switch($columnCode)
        @case('title')<td>{{ wordWrapper($model->title, false, 60) }}</td>@break
        @case('type')<td>{{ $model->type_label }}</td>@break
        @case('publish_date')<td>{{ $model->publish_date?->format('d-m-Y') }}</td>@break
        @case('file')<td>@if ($model->file_url)<a href="{{ $model->file_url }}" target="_blank" rel="noopener">PDF</a> · {{ $model->file_size_human }}@endif</td>@break
        @case('show_on_home')<td>{{ $model->show_on_home == config('core.yes') ? trans('core::core.options.yesno.yes') : trans('core::core.options.yesno.no') }}</td>@break
        @case('id')<td>{{ $model->id }}</td>@break
        @case('status')<td>{{ $statusOptions[$model->status] ?? '' }}</td>@break
        @case('sort_order')<td>{{ $model->sort_order }}</td>@break
        @case('updated_at')<td>{{ getFormatedDate($model->updated_at, getGridDateFormat()) }}</td>@break
        @default
            <td>{{ $model->{$columnCode} ?? '' }}</td>
@endswitch
