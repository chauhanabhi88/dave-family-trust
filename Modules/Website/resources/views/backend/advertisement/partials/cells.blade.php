@switch($columnCode)
        @case('image')<td>@if ($model->thumb_url)<a href="{{ $model->image_url }}" target="_blank" rel="noopener"><img src="{{ $model->thumb_url }}" alt="" height="80" style="max-width:100px;object-fit:contain"></a>@endif</td>@break
        @case('title')<td>{{ wordWrapper($model->title, false, 50) }}</td>@break
        @case('link_url')<td>{{ $model->link_url ? parse_url($model->link_url, PHP_URL_HOST) : '' }}</td>@break
        @case('start_date')<td>{{ $model->start_date?->format('d-m-Y') }}</td>@break
        @case('end_date')<td>{{ $model->end_date?->format('d-m-Y') }}</td>@break
        @case('live_state')<td><span class="badge badge-{{ ['live' => 'success', 'scheduled' => 'info', 'expired' => 'secondary'][$model->live_state] }}">{{ trans('website::advertisement.states.'.$model->live_state) }}</span></td>@break
        @case('id')<td>{{ $model->id }}</td>@break
        @case('status')<td>{{ $statusOptions[$model->status] ?? '' }}</td>@break
        @case('sort_order')<td>{{ $model->sort_order }}</td>@break
        @case('updated_at')<td>{{ getFormatedDate($model->updated_at, getGridDateFormat()) }}</td>@break
        @default
            <td>{{ $model->{$columnCode} ?? '' }}</td>
@endswitch
