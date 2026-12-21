<p>{{ trans('donation::integrity.mail.resolved_intro') }}</p>
<p>{{ trans('donation::integrity.mail.checked_at', ['time' => $checkedAt->copy()->timezone(config('donation.timezone'))->format('d M Y H:i')]) }}</p>
