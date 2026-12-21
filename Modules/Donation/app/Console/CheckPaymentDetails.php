<?php

namespace Modules\Donation\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Models\DonationIntegrityCheck;
use Modules\Donation\Services\PaymentDetailsIntegrity;
use Modules\Donation\Support\DonationSettings;

class CheckPaymentDetails extends Command
{
    protected $signature = 'donation:check-payment-details
        {--show : Print the result for every item (values are masked)}
        {--pin : Print the .env lines for the current settings, after the Trust has confirmed them}';

    protected $description = 'Check the donation payment details against the values pinned in .env';

    public function handle(PaymentDetailsIntegrity $integrity): int
    {
        if ($this->option('pin')) {
            return $this->printPins();
        }

        $report = $integrity->check('cron', scanPage: true);

        DonationIntegrityCheck::query()
            ->where('checked_at', '<', now()->subDays(config('donation.integrity.retention_days')))
            ->delete();

        $this->line('Payment details: '.trans('donation::integrity.results.'.$report->result));

        if ($this->option('show')) {
            $rows = [];
            foreach ($report->items as $item => $detail) {
                $rows[] = [$item, $detail['status'], $detail['expected'], $detail['found']];
            }
            $this->table(['Item', 'Status', 'Approved', 'Found'], $rows);
        }

        return self::SUCCESS;
    }

    private function printPins(): int
    {
        $this->warn('Copy these only after the Trust has confirmed every value, then run: php artisan config:cache');

        $qr = DonationSettings::string('upi_qr_image');
        $disk = Storage::disk('public');

        $pins = [
            'DONATION_PIN_UPI_ID' => DonationSettings::string('upi_id'),
            'DONATION_PIN_UPI_PAYEE_NAME' => DonationSettings::string('upi_payee_name'),
            'DONATION_PIN_BANK_ACCOUNT_NUMBER' => DonationSettings::string('bank_account_number'),
            'DONATION_PIN_BANK_IFSC' => DonationSettings::string('bank_ifsc'),
            'DONATION_PIN_BANK_ACCOUNT_NAME' => DonationSettings::string('bank_account_name'),
            'DONATION_PIN_UPI_QR_SHA256' => $qr !== '' && $disk->exists($qr) ? hash_file('sha256', $disk->path($qr)) : '',
        ];

        foreach ($pins as $key => $value) {
            $this->line($key.'="'.addcslashes($value, '"\\$').'"');
        }

        return self::SUCCESS;
    }
}
