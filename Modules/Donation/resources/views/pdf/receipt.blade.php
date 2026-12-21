<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $donation->receipt_no }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1D2939; }
        .head { text-align: center; border-bottom: 2px solid #0F2A44; padding-bottom: 8px; }
        .head img { max-height: 56px; max-width: 200px; }
        h1 { font-size: 16px; color: #0F2A44; margin: 6px 0 2px; }
        h2 { font-size: 13px; text-align: center; color: #C2410C; margin: 12px 0; }
        .muted { color: #667085; font-size: 9px; white-space: pre-line; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 5px 4px; border-bottom: 1px solid #E4E7EC; vertical-align: top; }
        td.label { width: 32%; color: #667085; }
        .amount { font-size: 15px; font-weight: bold; }
        .footer { margin-top: 14px; white-space: pre-line; }
        .signatory { margin-top: 34px; text-align: right; }
    </style>
</head>
<body>
    <div class="head">
        @if ($logo)
            <img src="{{ $logo }}" alt="">
        @endif
        <h1>{{ $trustName }}</h1>
        <div class="muted">{{ $trustAddress }}</div>
        @if ($registrationNo !== '' || $pan !== '')
            <div class="muted">{{ implode(' · ', array_filter([$registrationNo !== '' ? 'Reg. No: '.$registrationNo : null, $pan !== '' ? 'PAN: '.$pan : null])) }}</div>
        @endif
    </div>

    <h2>Donation Receipt</h2>

    <table>
        <tr><td class="label">Receipt number</td><td>{{ $donation->receipt_no }}</td></tr>
        <tr><td class="label">Date</td><td>{{ $issuedOn->format('d M Y') }}</td></tr>
        <tr><td class="label">Received from</td><td>{{ $donation->donor_name }}</td></tr>
        <tr><td class="label">Email</td><td>{{ $donation->donor_email }}</td></tr>
        <tr><td class="label">Mobile</td><td>{{ $donation->donor_phone }}</td></tr>
        <tr>
            <td class="label">Amount</td>
            <td><span class="amount">{{ format_inr((float) $donation->amount) }}</span><br>{{ amount_in_words_inr((float) $donation->amount) }}</td>
        </tr>
        <tr><td class="label">Paid by</td><td>{{ $donation->payment_method_label }} · Ref {{ $donation->upi_reference }} · {{ $donation->payment_date->format('d M Y') }}</td></tr>
    </table>

    @if ($footer !== '')
        <div class="footer">{{ $footer }}</div>
    @endif
    <div class="signatory">
        @if ($signatory !== '')
            {{ $signatory }}<br>
        @endif
        Authorised signatory
    </div>
</body>
</html>
