<p>{{ trans('donation::donation.mail.digest_body', ['count' => $pendingCount, 'amount' => format_inr($pendingAmount)]) }}</p>
<p><a href="{{ $reviewUrl }}">{{ trans('donation::donation.mail.digest_link') }}</a></p>
