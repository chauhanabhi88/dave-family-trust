<?php

namespace Modules\Donation\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Models\Donation;
use Modules\Donation\Support\DonationSettings;
use Modules\Website\Support\SiteSettings;

/**
 * The receipt PDF, made once and kept on the private disk.
 */
class ReceiptPdf
{
    /**
     * Make the PDF when it is missing and return its path on the `local` disk.
     */
    public function ensure(Donation $donation): string
    {
        $disk = Storage::disk('local');
        if ($donation->receipt_file && $disk->exists($donation->receipt_file)) {
            return $donation->receipt_file;
        }

        $year = FinancialYear::for($donation->payment_date);
        $path = 'donation/receipts/'.$year.'/'.preg_replace('/[^A-Za-z0-9\-]+/', '-', (string) $donation->receipt_no).'.pdf';

        $disk->put($path, Pdf::loadView('donation::pdf.receipt', $this->data($donation))
            ->setOption('isFontSubsettingEnabled', true)
            ->setPaper('a5', 'portrait')
            ->output());
        $donation->update(['receipt_file' => $path]);

        return $path;
    }

    /**
     * @return array<string, mixed>
     */
    public function data(Donation $donation): array
    {
        return [
            'donation' => $donation,
            'trustName' => (string) SiteSettings::get('site_name', config('app.name')),
            'trustAddress' => (string) SiteSettings::get('office_address', ''),
            'logo' => $this->logo(),
            'registrationNo' => DonationSettings::string('trust_registration_no'),
            'pan' => DonationSettings::string('trust_pan'),
            'footer' => DonationSettings::string('receipt_footer_text'),
            'signatory' => DonationSettings::string('receipt_signatory'),
            'issuedOn' => $donation->verified_at->timezone(config('donation.timezone')),
        ];
    }

    /**
     * The website logo as a data URI: the PDF renderer is not allowed to fetch files or URLs.
     */
    private function logo(): ?string
    {
        $path = (string) SiteSettings::get('logo', '');
        $type = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

        if ($type === null || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return 'data:'.$type.';base64,'.base64_encode((string) Storage::disk('public')->get($path));
    }
}
