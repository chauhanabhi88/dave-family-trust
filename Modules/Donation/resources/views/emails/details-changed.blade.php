<p>{{ trans('donation::integrity.mail.changed_intro', ['admin' => $adminName, 'time' => $changedAt->copy()->timezone(config('donation.timezone'))->format('d M Y H:i')]) }}</p>
<table border="1" cellpadding="6" cellspacing="0">
    <tr>
        <th>{{ trans('donation::integrity.columns.item') }}</th>
        <th>{{ trans('donation::integrity.mail.old') }}</th>
        <th>{{ trans('donation::integrity.mail.new') }}</th>
    </tr>
    @foreach ($changes as $item => $change)
        <tr>
            <td>{{ trans('donation::integrity.items.'.$item) }}</td>
            <td>{{ $change['old'] }}</td>
            <td>{{ $change['new'] }}</td>
        </tr>
    @endforeach
</table>
<p>{{ trans('donation::integrity.mail.action') }}</p>
