<?php

namespace Modules\Member\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Customer\Models\Customer;
use Modules\Member\Models\MemberProfile;

/**
 * Gives every member the shared default password. Passwords members chose themselves are lost,
 * so nothing is written without --commit.
 */
class SetDefaultPassword extends Command
{
    protected $signature = 'member:set-default-password {--commit : Change the passwords; without it only the numbers are shown}';

    protected $description = 'Set the default password (config member.default_password) on every member account';

    public function handle(): int
    {
        $password = (string) config('member.default_password');
        if ($password === '') {
            $this->error('No default password is configured (MEMBER_DEFAULT_PASSWORD).');

            return self::FAILURE;
        }

        $members = Customer::query()->whereIn('id', MemberProfile::query()->select('customer_id'));
        $total = (clone $members)->count();
        $loggedIn = DB::table('customer_login_log')->whereIn('customer_id', (clone $members)->select('id'))->distinct()->count('customer_id');

        $this->line("Members: {$total}. Of these, {$loggedIn} have logged in before and may have their own password.");

        if (! $this->option('commit')) {
            $this->line('Nothing was changed. Run again with --commit to set the password.');

            return self::SUCCESS;
        }

        // One hash serves everyone; "remember me" cookies made with the old password stop working.
        // The password is shared and known, so require each member to set their own at next login.
        $changed = $members->update([
            'password' => Hash::make($password),
            'remember_token' => null,
            'must_change_password' => (int) config('core.yes'),
        ]);
        $this->info("Password set for {$changed} members.");

        return self::SUCCESS;
    }
}
