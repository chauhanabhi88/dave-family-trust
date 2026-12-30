<?php

namespace Modules\Donation\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Donation\Actions\SubmitDonation;
use Modules\Donation\Http\Requests\Front\StoreDonationRequest;
use Modules\Donation\Models\Donation;
use Modules\Donation\Repositories\DonorStoryRepository;
use Modules\Donation\Services\IntegrityReport;
use Modules\Donation\Services\PaymentDetailsIntegrity;
use Modules\Donation\Services\ReceiptPdf;
use Modules\Donation\Services\UpiLink;
use Modules\Donation\Support\DonationSettings;
use Modules\Member\Models\MemberProfile;
use Modules\Theme\Support\SiteLayoutData;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class DonationController extends FrontendController
{
    /**
     * Also rendered by the payment-details check, which reads the page the way a visitor gets it.
     */
    public function index(Request $request, PaymentDetailsIntegrity $integrity, UpiLink $upiLink): View
    {
        $report = $integrity->forPage((bool) $request->attributes->get('donation_scan'));
        $blocked = $report->isBlocked();

        return view('donation::frontend.index', [
            'blocked' => $blocked,
            'officePhone' => $blocked ? (SiteLayoutData::resolve([])['phones'][0]['label'] ?? '') : '',
            'upi' => $blocked ? null : $this->upiDetails($report, $upiLink),
            'bank' => $blocked ? [] : $this->bankDetails($report),
            'donationImage' => DonationSettings::imageUrl('donation_image'),
            'intro' => DonationSettings::string('intro_text'),
            'instructions' => DonationSettings::string('payment_instructions'),
            'verificationNote' => DonationSettings::string('verification_note'),
            'minimum' => DonationSettings::minAmount(),
            'maximum' => DonationSettings::maxAmount(),
            'suggested' => DonationSettings::suggestedAmounts(),
            'screenshotMaxMb' => max(1, (int) floor((int) DonationSettings::get('screenshot_max_kb') / 1024)),
            'photoMaxMb' => max(1, (int) floor((int) DonationSettings::get('donor_photo_max_kb') / 1024)),
            'today' => now(config('donation.timezone')),
            'maxAgeDays' => config('donation.payment_date_max_age_days'),
            'prefill' => $this->prefill(),
        ]);
    }

    public function store(StoreDonationRequest $request, SubmitDonation $submit): RedirectResponse
    {
        try {
            $donation = $submit(
                $request->donationData(),
                $request->file('screenshot'),
                $request->file('donor_photo'),
                Auth::guard('customer')->user(),
            );
        } catch (Throwable $e) {
            Log::error('A donation submission could not be stored.', ['error' => $e->getMessage()]);

            return redirect()->to(route('donation.index', updateUrlParams()).'#donate')
                ->withInput()
                ->with('error', trans('donation::frontend.messages.submit_failed'));
        }

        return redirect()->to(URL::temporarySignedRoute('donation.thanks', now()->addDays((int) config('donation.signed_url_days')), $donation));
    }

    public function thanks(Donation $donation): Response
    {
        return response()
            ->view('donation::frontend.thanks', ['donation' => $donation])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    /**
     * The signed link in the receipt email. A refunded donation has no receipt to hand out.
     */
    public function receipt(Donation $donation, ReceiptPdf $pdf): Response
    {
        abort_unless($donation->isVerified(), 404);

        return Storage::disk('local')->download(
            $pdf->ensure($donation),
            str_replace('/', '-', (string) $donation->receipt_no).'.pdf',
            ['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer'],
        );
    }

    public function donors(DonorStoryRepository $stories): View
    {
        abort_unless(DonationSettings::isYes('donor_wall_enabled') && DonationSettings::isYes('donors_page_enabled'), 404);

        return view('donation::frontend.donors', [
            'heading' => DonationSettings::string('donor_wall_heading'),
            'stories' => $stories->paginatePublic(12),
        ]);
    }

    /**
     * @return array{qr: string|null, id: string, payee: string, link: string|null}|null
     */
    private function upiDetails(IntegrityReport $report, UpiLink $upiLink): ?array
    {
        $id = $report->value('upi_id');
        $qr = $report->value('upi_qr');
        $qr = $qr !== '' && Storage::disk('public')->exists($qr) ? Storage::disk('public')->url($qr) : null;

        if ($id === '' && $qr === null) {
            return null;
        }

        return [
            'qr' => $qr,
            'id' => $id,
            'payee' => $report->value('upi_payee_name'),
            'link' => $id === '' ? null : $upiLink->build(),
        ];
    }

    /**
     * @return array<string, array{value: string, mono: bool}> label => value
     */
    private function bankDetails(IntegrityReport $report): array
    {
        if (! DonationSettings::isYes('show_bank_details') || $report->value('bank_account_number') === '') {
            return [];
        }

        $rows = [
            'account_name' => [$report->value('bank_account_name'), false],
            'account_number' => [$report->value('bank_account_number'), true],
            'ifsc' => [$report->value('bank_ifsc'), true],
            'bank_name' => [DonationSettings::string('bank_name'), false],
            'branch' => [DonationSettings::string('bank_branch'), false],
            'account_type' => [DonationSettings::string('bank_account_type'), false],
        ];

        $details = [];
        foreach ($rows as $key => [$value, $mono]) {
            if ($value !== '') {
                $details[trans('donation::frontend.bank.'.$key)] = ['value' => $value, 'mono' => $mono];
            }
        }

        return $details;
    }

    /**
     * @return array<string, string>
     */
    private function prefill(): array
    {
        $member = Auth::guard('customer')->user();
        if (! $member) {
            return [];
        }

        return [
            'donor_name' => $member->full_name,
            'donor_email' => (string) $member->email,
            'donor_phone' => (string) $member->contact_number,
            'donor_address' => class_exists(MemberProfile::class)
                ? (string) MemberProfile::where('customer_id', $member->id)->value('home_address')
                : '',
        ];
    }
}
