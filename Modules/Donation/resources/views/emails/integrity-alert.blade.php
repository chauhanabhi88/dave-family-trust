<p><strong>{{ trans('donation::integrity.mail.alert_intro') }}</strong></p>
<p>
    {{ trans('donation::integrity.mail.trigger', ['trigger' => trans('donation::integrity.triggers.'.$trigger)]) }}<br>
    @if ($adminName)
        {{ trans('donation::integrity.mail.changed_by', ['admin' => $adminName]) }}<br>
    @endif
    {{ trans('donation::integrity.mail.checked_at', ['time' => $checkedAt->copy()->timezone(config('donation.timezone'))->format('d M Y H:i')]) }}
</p>
<table border="1" cellpadding="6" cellspacing="0">
    <tr>
        <th>{{ trans('donation::integrity.columns.item') }}</th>
        <th>{{ trans('donation::integrity.columns.expected') }}</th>
        <th>{{ trans('donation::integrity.columns.found') }}</th>
    </tr>
    @foreach ($failures as $item => $detail)
        <tr>
            <td>{{ trans('donation::integrity.items.'.$item) }}</td>
            <td>{{ $detail['expected'] }}</td>
            <td>{{ $detail['found'] }}</td>
        </tr>
    @endforeach
</table>
<p>{{ trans('donation::integrity.mail.action') }}</p>
