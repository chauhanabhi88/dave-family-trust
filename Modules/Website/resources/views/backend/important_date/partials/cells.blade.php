@switch($columnCode)
        @case('date_label')<td lang="gu">{{ wordWrapper($model->date_label, false, 40) }}</td>@break
        @case('title')<td lang="gu">{{ wordWrapper($model->title, false, 60) }}</td>@break
        @case('event_date')<td>{{ $model->event_date?->format('d-m-Y') }}</td>@break
        @case('id')<td>{{ $model->id }}</td>@break
        @case('status')<td>{{ $statusOptions[$model->status] ?? '' }}</td>@break
        @case('sort_order')<td>{{ $model->sort_order }}</td>@break
        @case('updated_at')<td>{{ getFormatedDate($model->updated_at, getGridDateFormat()) }}</td>@break
        @default
            <td>{{ $model->{$columnCode} ?? '' }}</td>
@endswitch
