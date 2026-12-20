@switch($columnCode)
        @case('city')<td lang="gu">{{ $model->city }}</td>@break
        @case('distance_km')<td>{{ $model->distance_km }} km</td>@break
        @case('id')<td>{{ $model->id }}</td>@break
        @case('status')<td>{{ $statusOptions[$model->status] ?? '' }}</td>@break
        @case('sort_order')<td>{{ $model->sort_order }}</td>@break
        @case('updated_at')<td>{{ getFormatedDate($model->updated_at, getGridDateFormat()) }}</td>@break
        @default
            <td>{{ $model->{$columnCode} ?? '' }}</td>
@endswitch
