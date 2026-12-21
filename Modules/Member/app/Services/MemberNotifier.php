<?php

namespace Modules\Member\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Modules\Customer\Models\Customer;
use Modules\Member\Emails\MemberMail;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberProfile;

/**
 * Every email the member workflow sends. A mail problem is logged and never undoes the
 * change that was already saved.
 */
class MemberNotifier
{
    public function __construct(private MemberSettings $settings) {}

    public function registrationReceived(Customer $customer): void
    {
        $this->queue('member-registration-received', (string) $customer->email, ['member_name' => $this->name($customer)]);
    }

    public function changesSubmitted(MemberChangeRequest $request): void
    {
        $customer = $request->profile->customer;

        $this->queue('member-profile-submitted-admin', $this->settings->adminEmail(), [
            'member_name' => $this->name($customer),
            'type' => trans('member::member_change.mail_type'),
            'changed_fields' => collect($request->changed_fields)->map(fn (string $field) => trans('member::member.labels.'.$field))->implode(', '),
            'review_url' => route('admin.member_change.review', updateUrlParams([$request->id])),
        ]);
    }

    public function accountApproved(MemberProfile $profile): void
    {
        $this->queue('member-account-approved', (string) $profile->customer->email, [
            'member_name' => $this->name($profile->customer),
            'login_url' => route('customer.login', updateUrlParams()),
            'profile_url' => route('member.profile', updateUrlParams([$profile->slug])),
        ]);
    }

    public function accountRejected(MemberProfile $profile, string $reason): void
    {
        $this->queue('member-account-rejected', (string) $profile->customer->email, [
            'member_name' => $this->name($profile->customer),
            'reason' => $reason,
            'contact_url' => Route::has('contact.index') ? route('contact.index', updateUrlParams()) : url('/'),
        ]);
    }

    public function changesApproved(MemberProfile $profile): void
    {
        $this->queue('member-profile-approved', (string) $profile->customer->email, [
            'member_name' => $this->name($profile->customer),
            'profile_url' => route('member.profile', updateUrlParams([$profile->slug])),
        ]);
    }

    public function changesRejected(MemberProfile $profile, string $reason): void
    {
        $this->queue('member-profile-rejected', (string) $profile->customer->email, [
            'member_name' => $this->name($profile->customer),
            'reason' => $reason,
            'account_url' => route('member.account.index', updateUrlParams()),
        ]);
    }

    /**
     * @param  array<string, string>  $params
     */
    private function queue(string $slug, string $recipients, array $params): void
    {
        // Placeholder addresses of imported members cannot receive mail.
        if ($recipients === '' || str_ends_with($recipients, config('member.placeholder_email_suffix'))) {
            return;
        }

        try {
            Mail::queue(new MemberMail($slug, $recipients, $params));
        } catch (\Throwable $e) {
            Log::error('Member mail could not be queued.', ['slug' => $slug, 'error' => $e->getMessage()]);
        }
    }

    private function name(Customer $customer): string
    {
        return trim($customer->first_name.' '.$customer->last_name);
    }
}
