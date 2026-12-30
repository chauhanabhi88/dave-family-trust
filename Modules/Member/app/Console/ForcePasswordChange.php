<?php

namespace Modules\Member\Console;

use Illuminate\Console\Command;
use Modules\Customer\Models\Customer;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Services\MemberSettings;

/**
 * Flags every member so they must set a new password at next login (enforced only while the
 * "force_password_change" member setting is on). Use it to re-run a password rotation later.
 */
class ForcePasswordChange extends Command
{
    protected $signature = 'member:force-password-change {--commit : Flag the members; without it only the number is shown}';

    protected $description = 'Require all members to set a new password at next login (needs the force_password_change setting on to take effect)';

    public function handle(): int
    {
        $members = Customer::query()->whereIn('id', MemberProfile::query()->select('customer_id'));
        $total = (clone $members)->count();

        if (! $this->option('commit')) {
            $this->line("{$total} members would be asked to change their password at next login.");
            $this->line('Nothing was changed. Run again with --commit to apply.');

            return self::SUCCESS;
        }

        $changed = $members->update(['must_change_password' => (int) config('core.yes')]);
        $this->info("{$changed} members will be asked to set a new password at next login.");

        if (! app(MemberSettings::class)->forcePasswordChange()) {
            $this->warn('The "force password change" member setting is off, so this is not enforced yet. Turn it on in Settings.');
        }

        return self::SUCCESS;
    }
}
