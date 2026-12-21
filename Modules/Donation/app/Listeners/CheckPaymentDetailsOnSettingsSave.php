<?php

namespace Modules\Donation\Listeners;

use Modules\Donation\Services\IntegrityAlerter;
use Modules\Donation\Services\PaymentDetailsIntegrity;
use Modules\Settings\Events\SettingsSaved;
use Modules\User\Models\User;
use Throwable;

class CheckPaymentDetailsOnSettingsSave
{
    /**
     * @var list<string>
     */
    private const WATCHED = [
        'upi_id', 'upi_payee_name', 'bank_account_number', 'bank_ifsc', 'bank_account_name', 'upi_qr_image',
    ];

    public function __construct(private PaymentDetailsIntegrity $integrity, private IntegrityAlerter $alerter) {}

    public function handle(SettingsSaved $event): void
    {
        if (strtolower($event->module) !== 'donation') {
            return;
        }

        try {
            $adminName = $event->adminId ? User::find($event->adminId)?->name : null;
            $changes = [];

            foreach (self::WATCHED as $key) {
                $old = trim((string) ($event->old[$key] ?? ''));
                $new = trim((string) ($event->new[$key] ?? ''));

                if ($old !== $new) {
                    $changes[$key] = ['old' => PaymentDetailsIntegrity::mask($old), 'new' => PaymentDetailsIntegrity::mask($new)];
                }
            }

            $this->integrity->check('settings_saved', adminName: $adminName);

            if ($changes !== []) {
                $this->alerter->detailsChanged($changes, $adminName);
            }
        } catch (Throwable $e) {
            // The settings are already saved; the next cron run checks them again.
            report($e);
        }
    }
}
