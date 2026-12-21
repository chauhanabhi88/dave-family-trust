@switch($columnCode)
    @case('id')<td>{{ $model->id }}</td>@break
    @case('cover')
        <td>
            @if ($cover = $model->coverPhoto())
                <img src="{{ $cover->thumb_url }}" alt="" width="56" height="56" style="object-fit:cover">
            @else
                <span class="text-muted"><i class="fas fa-image fa-2x"></i></span>
            @endif
        </td>
        @break
    @case('title')<td>{{ wordWrapper($model->title, false, 50) }}</td>@break
    @case('photo_count')<td>{{ $model->photos_count }}</td>@break
    @case('album_date')<td>{{ $model->album_date?->format('d M Y') }}</td>@break
    @case('status')<td>{{ $statusOptions[$model->status] ?? '' }}</td>@break
    @case('sort_order')<td>{{ $model->sort_order }}</td>@break
    @case('updated_at')<td>{{ getFormatedDate($model->updated_at, getGridDateFormat()) }}</td>@break
    @default
        <td>{{ $model->{$columnCode} ?? '' }}</td>
@endswitch
