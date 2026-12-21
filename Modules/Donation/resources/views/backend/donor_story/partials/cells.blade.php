@switch($columnCode)
    @case('id')<td>{{ $model->id }}</td>@break
    @case('photo')
        <td>
            @if ($model->thumb_url)
                <img src="{{ $model->thumb_url }}" alt="" width="50" height="60" style="object-fit:cover">
            @else
                <span class="text-muted"><i class="fas fa-user fa-2x"></i></span>
            @endif
        </td>
        @break
    @case('donor_name')<td>{{ wordWrapper($model->donor_name, false, 40) }}</td>@break
    @case('amount')<td>{{ $model->amount_label }}</td>@break
    @case('donation_date')<td>{{ $model->donation_date?->format('d M Y') }}</td>@break
    @case('source')<td><span class="badge badge-{{ $model->isFromDonation() ? 'info' : 'secondary' }}">{{ trans('donation::donor_story.sources.'.($model->isFromDonation() ? 'website' : 'manual')) }}</span></td>@break
    @case('is_featured')<td>{{ $model->is_featured === (int) config('core.yes') ? '★' : '' }}</td>@break
    @case('status')<td>{{ $statusOptions[$model->status] ?? '' }}</td>@break
    @case('updated_at')<td>{{ getFormatedDate($model->updated_at, getGridDateFormat()) }}</td>@break
    @default
        <td>{{ $model->{$columnCode} ?? '' }}</td>
@endswitch
