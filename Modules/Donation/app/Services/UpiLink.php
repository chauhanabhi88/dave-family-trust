<?php

namespace Modules\Donation\Services;

use Modules\Donation\Support\DonationSettings;

/**
 * The "Pay with a UPI app" deep link. It is built from the approved UPI ID in .env, so a
 * changed setting can never redirect a payment.
 */
class UpiLink
{
    public function build(?float $amount = null): ?string
    {
        if (! DonationSettings::isYes('show_upi_link')) {
            return null;
        }

        $upiId = trim((string) config('donation.integrity.pins.upi_id')) ?: DonationSettings::string('upi_id');
        if ($upiId === '' || DonationSettings::string('upi_id') === '') {
            return null;
        }

        $payee = trim((string) config('donation.integrity.pins.upi_payee_name')) ?: DonationSettings::string('upi_payee_name');

        $link = 'upi://pay?pa='.str_replace('%40', '@', rawurlencode($upiId))
            .'&pn='.rawurlencode($payee)
            .'&cu=INR&tn=Donation';

        return $amount ? $link.'&am='.number_format($amount, 2, '.', '') : $link;
    }
}
