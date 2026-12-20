@switch($columnCode)
        @case('photo')<td>@if ($model->thumb_url)<a href="{{ $model->photo_url }}" target="_blank" rel="noopener"><img src="{{ $model->thumb_url }}" alt="" height="80" style="max-width:70px;object-fit:cover"></a>@endif</td>@break
        @case('student_name')<td>{{ wordWrapper($model->student_name, false, 40) }}</td>@break
        @case('achievement')<td>{{ wordWrapper($model->achievement, false, 50) }}</td>@break
        @case('category')<td>{{ $model->category_label }}</td>@break
        @case('achievement_date')<td>{{ $model->achievement_date?->format('d-m-Y') }}</td>@break
        @case('guardian_consent')<td>{{ $model->guardian_consent == config('core.yes') ? '✓' : '—' }}</td>@break
        @case('show_on_home')<td>{{ $model->show_on_home == config('core.yes') ? '✓' : '—' }}</td>@break
        @case('id')<td>{{ $model->id }}</td>@break
        @case('status')<td>{{ $statusOptions[$model->status] ?? '' }}</td>@break
        @case('sort_order')<td>{{ $model->sort_order }}</td>@break
        @case('updated_at')<td>{{ getFormatedDate($model->updated_at, getGridDateFormat()) }}</td>@break
        @default
            <td>{{ $model->{$columnCode} ?? '' }}</td>
@endswitch
