@switch($columnCode)
    @case('id')<td>{{ $model->id }}</td>@break
    @case('photo')<td><x-theme::frontend.avatar :src="$model->thumb_url" :name="$model->customer->first_name.' '.$model->customer->last_name" :size="44" /></td>@break
    @case('name')<td>{{ $model->customer->first_name }} {{ $model->customer->last_name }}</td>@break
    @case('email')<td>{{ $model->customer->email }}</td>@break
    @case('mobile')<td>{{ $model->customer->contact_number }}</td>@break
    @case('city')<td>{{ $model->city }}</td>@break
    @case('approval_status')
        <td><span class="badge badge-{{ [1 => 'secondary', 2 => 'warning', 3 => 'success', 4 => 'danger'][$model->approval_status] ?? 'secondary' }}">{{ trans('member::member.approval.'.$model->approval_status) }}</span></td>
        @break
    @case('changes')<td>@if ($model->has_pending)<span class="badge badge-info">{{ trans('member::member.labels.changes') }}: {{ mb_strtolower(trans('member::member_change.statuses.1')) }}</span>@endif</td>@break
    @case('account_status')
        <td>{{ trans('member::member.account.'.(! $model->approved_at ? 'awaiting' : ($model->customer->status == config('core.enabled') ? 'active' : 'inactive'))) }}</td>
        @break
    @case('email_verified')<td>{{ $model->customer->email_verified_at ? '✓' : '—' }}</td>@break
    @case('registered_at')<td>{{ getFormatedDate($model->customer->created_at, getGridDateFormat()) }}</td>@break
    @default
        <td></td>
@endswitch
