<?php

namespace Modules\Mail\Support;

use InvalidArgumentException;

/**
 * Built-in default templates for every email the Trust site sends.
 *
 * The seeder copies these into `mail_templates` (where the Trust edits them), and
 * {@see TemplatedMail} falls back to them when a row is missing, disabled or blank,
 * so a message never goes out with an empty body.
 */
class TrustMailTemplates
{
    /**
     * @return array<string, array{name: string, subject: string, body: string}>
     */
    public static function all(): array
    {
        return [
            'customer-register-verify-email' => [
                'name' => 'Member: verify email',
                'subject' => 'Please verify your email',
                'body' => self::layout('Please verify your email', '
                    <p>Hello ##customer_name##,</p>
                    <p>Thank you for registering. Please confirm your email address to continue.</p>
                    '.self::button('##link##', 'Verify my email').'
                    <p>After verification, the Trust will review your registration. You will be able to log in once it is approved.</p>'),
            ],
            'admin-notification-customer-registartion' => [
                'name' => 'Trust: new registration',
                'subject' => 'New member registration awaiting approval',
                'body' => self::layout('New member registration', '
                    <p>A new member has registered on the website.</p>
                    '.self::details(['Name' => '##customer_name##', 'Email' => '##customer_email##', 'Contact number' => '##customer_contact##', 'Member id' => '##customer_id##']).'
                    '.self::button('##review_url##', 'Review registration')),
            ],
            'customer-reset-password' => [
                'name' => 'Member: reset password',
                'subject' => 'Reset your password',
                'body' => self::layout('Reset your password', '
                    <p>We received a request to reset the password for ##email##.</p>
                    '.self::button('##reset_url##', 'Choose a new password').'
                    <p>If you did not ask for this, you can ignore this email. Your password will not change.</p>'),
            ],
            'admin-reset-password' => [
                'name' => 'Admin: reset password',
                'subject' => 'Reset your admin password',
                'body' => self::layout('Reset your admin password', '
                    <p>We received a request to reset the admin password for ##email##.</p>
                    '.self::button('##reset_url##', 'Choose a new password').'
                    <p>If you did not ask for this, you can ignore this email.</p>'),
            ],
            'member-registration-received' => [
                'name' => 'Member: registration received',
                'subject' => 'We have received your registration',
                'body' => self::layout('Registration received', '
                    <p>Hello ##member_name##,</p>
                    <p>We have received your registration. The Trust will review it and write to you once a decision is made.</p>'),
            ],
            'member-account-approved' => [
                'name' => 'Member: account approved',
                'subject' => 'Your membership is approved',
                'body' => self::layout('Your membership is approved', '
                    <p>Hello ##member_name##,</p>
                    <p>Your registration has been approved. You can now log in to your account.</p>
                    '.self::button('##login_url##', 'Log in').'
                    <p>You can keep your details up to date from your <a href="##profile_url##" style="color:#C2410C;">profile</a>.</p>'),
            ],
            'member-account-rejected' => [
                'name' => 'Member: registration not approved',
                'subject' => 'About your registration',
                'body' => self::layout('About your registration', '
                    <p>Hello ##member_name##,</p>
                    <p>We are sorry, but your registration could not be approved.</p>
                    <p><strong>Reason:</strong> ##reason##</p>
                    <p>If you think this is a mistake, please <a href="##contact_url##" style="color:#C2410C;">contact the Trust</a>.</p>'),
            ],
            'member-profile-submitted-admin' => [
                'name' => 'Trust: profile changes submitted',
                'subject' => 'Member profile changes awaiting approval',
                'body' => self::layout('Profile changes awaiting approval', '
                    <p>##member_name## has submitted changes to their ##type##.</p>
                    '.self::details(['Changed' => '##changed_fields##']).'
                    '.self::button('##review_url##', 'Review changes')),
            ],
            'member-profile-approved' => [
                'name' => 'Member: changes approved',
                'subject' => 'Your profile changes are live',
                'body' => self::layout('Your profile changes are live', '
                    <p>Hello ##member_name##,</p>
                    <p>The changes you submitted have been approved and are now visible.</p>
                    '.self::button('##profile_url##', 'View my profile')),
            ],
            'member-profile-rejected' => [
                'name' => 'Member: changes not approved',
                'subject' => 'About your profile changes',
                'body' => self::layout('About your profile changes', '
                    <p>Hello ##member_name##,</p>
                    <p>We could not approve the changes you submitted.</p>
                    <p><strong>Reason:</strong> ##reason##</p>
                    '.self::button('##account_url##', 'Go to my account')),
            ],
            'contact-us-inquiry' => [
                'name' => 'Trust: contact enquiry',
                'subject' => 'New enquiry from the website',
                'body' => self::layout('New enquiry', '
                    <p>Someone sent an enquiry through the website contact form.</p>
                    '.self::details(['Name' => '##name##', 'Email' => '##email##', 'Phone' => '##phone##', 'Message' => '##question##'])),
            ],
            'suggestion-received' => [
                'name' => 'Trust: suggestion',
                'subject' => 'New suggestion from the website',
                'body' => self::layout('New suggestion', '
                    <p>Someone sent a suggestion through the website.</p>
                    '.self::details(['Name' => '##name##', 'Email' => '##email##', 'Suggestion' => '##message##'])),
            ],
            'donation-submitted' => [
                'name' => 'Donor: donation details received',
                'subject' => 'We have received your donation details (##reference##)',
                'body' => self::layout('Thank you for your donation', '
                    <p>Dear ##donor_name##,</p>
                    <p>We have received the details of your donation.</p>
                    '.self::details(['Reference' => '##reference##', 'Amount' => '##amount##', 'Payment date' => '##payment_date##', 'Payment reference' => '##upi_reference##']).'
                    <p>##verification_note##</p>
                    <p>Your receipt will be emailed after the Trust verifies the payment.</p>'),
            ],
            'donation-submitted-admin' => [
                'name' => 'Trust: donation to verify',
                'subject' => 'New donation to verify: ##amount##',
                'body' => self::layout('New donation to verify', '
                    <p>A donation was submitted on the website and is waiting for verification.</p>
                    '.self::details(['Donor' => '##donor_name##', 'Amount' => '##amount##', 'Reference' => '##reference##', 'Payment method' => '##payment_method##', 'Payment reference' => '##upi_reference##']).'
                    '.self::button('##review_url##', 'Verify donation')),
            ],
            'donation-receipt' => [
                'name' => 'Donor: receipt',
                'subject' => 'Donation receipt ##receipt_no##',
                'body' => self::layout('Donation receipt', '
                    <p>Dear ##donor_name##,</p>
                    <p>Thank you. Your donation has been verified and your receipt is attached to this email.</p>
                    '.self::details(['Receipt no.' => '##receipt_no##', 'Date' => '##date##', 'Amount' => '##amount##', 'In words' => '##amount_words##', 'Payment method' => '##payment_method##', 'Payment reference' => '##upi_reference##']).'
                    '.self::button('##receipt_url##', 'Download receipt')),
            ],
            'donation-rejected' => [
                'name' => 'Donor: donation could not be verified',
                'subject' => 'About your donation ##reference##',
                'body' => self::layout('About your donation', '
                    <p>Dear ##donor_name##,</p>
                    <p>We could not verify your donation of ##amount## (reference ##reference##).</p>
                    <p><strong>Reason:</strong> ##reason##</p>
                    <p>Please <a href="##contact_url##" style="color:#C2410C;">contact the Trust</a> and we will help you.</p>'),
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return array{name: string, subject: string, body: string}
     */
    public static function definition(string $slug): array
    {
        return self::all()[$slug] ?? throw new InvalidArgumentException("No default mail template for [{$slug}].");
    }

    private static function layout(string $heading, string $inner): string
    {
        return '<div style="background:#F4F6F8;padding:24px 0;font-family:Arial,Helvetica,sans-serif;">'
            .'<table role="presentation" width="600" align="center" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFFFFF;border-radius:8px;overflow:hidden;">'
            .'<tr><td style="background:#0F2A44;color:#FFFFFF;padding:18px 28px;font-size:18px;font-weight:bold;">##app_name##</td></tr>'
            .'<tr><td style="padding:28px;color:#1F2937;font-size:15px;line-height:1.6;">'
            .'<h2 style="margin:0 0 16px;color:#0F2A44;font-size:20px;">'.$heading.'</h2>'
            .trim($inner)
            .'</td></tr>'
            .'<tr><td style="padding:16px 28px;background:#F4F6F8;color:#6B7280;font-size:12px;">This email was sent by ##app_name## &middot; <a href="##base_url##" style="color:#6B7280;">##base_url##</a></td></tr>'
            .'</table></div>';
    }

    private static function button(string $url, string $label): string
    {
        return '<p style="margin:24px 0;"><a href="'.$url.'" style="background:#C2410C;color:#FFFFFF;text-decoration:none;padding:12px 22px;border-radius:6px;display:inline-block;font-weight:bold;">'.$label.'</a></p>';
    }

    /**
     * @param  array<string, string>  $rows
     */
    private static function details(array $rows): string
    {
        $html = '<table role="presentation" cellpadding="6" cellspacing="0" style="margin:12px 0;border-collapse:collapse;">';
        foreach ($rows as $label => $value) {
            $html .= '<tr><td style="color:#6B7280;vertical-align:top;padding-right:16px;">'.$label.'</td><td style="font-weight:bold;">'.$value.'</td></tr>';
        }

        return $html.'</table>';
    }
}
