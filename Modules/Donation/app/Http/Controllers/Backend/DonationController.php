<?php

namespace Modules\Donation\Http\Controllers\Backend;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Donation\Actions\CorrectDonation;
use Modules\Donation\Actions\CreateStoryFromDonation;
use Modules\Donation\Actions\MarkDonationRefunded;
use Modules\Donation\Actions\RejectDonation;
use Modules\Donation\Actions\VerifyDonation;
use Modules\Donation\Exports\DonationsExport;
use Modules\Donation\Http\Requests\Backend\CorrectRequest;
use Modules\Donation\Http\Requests\Backend\RefundRequest;
use Modules\Donation\Http\Requests\Backend\RejectRequest;
use Modules\Donation\Http\Requests\Backend\VerifyRequest;
use Modules\Donation\Jobs\GenerateAndSendReceipt;
use Modules\Donation\Models\Donation;
use Modules\Donation\Models\DonationIntegrityCheck;
use Modules\Donation\Repositories\DonationRepository;
use Modules\Donation\Services\DonationActivity;
use Modules\Donation\Services\ReceiptPdf;
use Modules\User\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Donations are worked, never typed in or deleted: there is no create, edit or delete here.
 */
class DonationController extends BackendController
{
    public function __construct(private DonationRepository $donations)
    {
        parent::__construct();
    }

    public function index(Request $request)
    {
        $name = config('donation.donation.name');
        applyLinkedFilters($request, $name, ['status', 'payment_from', 'payment_to', 'verified_from', 'verified_to']);

        // The sidebar's "Awaiting Verification" carries no query: it must not keep "All".
        if ($request->query() === []) {
            Session::forget(strtolower($name).'_filter.status');
        }

        return view('donation::backend.donation.index', $this->gridData($request));
    }

    public function all(): RedirectResponse
    {
        // updateUrlParams() drops keys, so the query is added afterwards.
        return redirect()->to(route('admin.donation.index', updateUrlParams()).'?status=all');
    }

    public function filters(Request $request): JsonResponse
    {
        try {
            setFilterSession(config('donation.donation.name'), $request);
            $content = view('donation::backend.donation.partials.grid', $this->gridData($request));

            return response()->json([
                'type' => 'success',
                'content' => ['element' => 'collection', 'html' => $content->render()],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function view(int $id, DonationActivity $activity)
    {
        $donation = Donation::with(['verifier', 'story'])->findOrFail($id);
        $activities = $activity->for($donation);

        return view('donation::backend.donation.view', [
            'donation' => $donation,
            'duplicates' => $donation->duplicates()->orderByDesc('id')->limit(10)->get(),
            'timeline' => $activities,
            'admins' => User::whereIn('id', $activities->pluck('admin_id')->unique())->get()->keyBy('id'),
            'mismatch' => DonationIntegrityCheck::currentMismatch(),
        ]);
    }

    public function screenshot(int $id): Response
    {
        return $this->privateImage(Donation::findOrFail($id)->screenshot_path);
    }

    public function donorPhoto(int $id): Response
    {
        return $this->privateImage(Donation::findOrFail($id)->donor_photo_path);
    }

    public function correct(CorrectRequest $request, int $id, CorrectDonation $correct): RedirectResponse
    {
        $data = $request->validated();
        $done = $correct(
            Donation::findOrFail($id),
            (float) $data['amount'],
            Carbon::createFromFormat(config('core.encrypt.php_datepicker_format'), $data['payment_date']),
            trim($data['reason']),
            $request->user(),
        );

        return $this->back($id, $done, 'corrected_success');
    }

    public function verify(VerifyRequest $request, int $id, VerifyDonation $verify): RedirectResponse
    {
        $done = $verify(Donation::findOrFail($id), $request->user(), $request->validated('upi_reference'), $request->story());

        return $this->back($id, $done, 'verified_success');
    }

    public function reject(RejectRequest $request, int $id, RejectDonation $reject): RedirectResponse
    {
        $done = $reject(Donation::findOrFail($id), trim($request->validated('reason')), $request->user());

        return $this->back($id, $done, 'rejected_success');
    }

    public function createStory(Request $request, int $id, CreateStoryFromDonation $createStory)
    {
        $donation = Donation::findOrFail($id);
        if (! $donation->canHaveStory()) {
            return $this->back($id, false, 'verified_success', 'story_not_allowed');
        }

        $story = $createStory($donation, [
            'show_amount' => $donation->consent_show_amount,
            'use_photo' => true,
        ], $request->user());

        return redirect()->route('admin.donor_story.edit', updateUrlParams([$story->id]))
            ->with('success', trans('donation::donor_story.messages.created_from_donation'));
    }

    public function receipt(int $id, ReceiptPdf $pdf): Response
    {
        $donation = Donation::findOrFail($id);
        abort_unless($donation->isVerified(), 404);

        return Storage::disk('local')->response(
            $pdf->ensure($donation),
            str_replace('/', '-', (string) $donation->receipt_no).'.pdf',
            ['Cache-Control' => 'no-store, private'],
        );
    }

    public function resendReceipt(int $id): RedirectResponse
    {
        $donation = Donation::findOrFail($id);
        if ($donation->isVerified()) {
            GenerateAndSendReceipt::dispatch($donation->id);
        }

        return $this->back($id, $donation->isVerified(), 'receipt_queued', 'not_verified');
    }

    public function markRefunded(RefundRequest $request, int $id, MarkDonationRefunded $refund): RedirectResponse
    {
        $done = $refund(Donation::findOrFail($id), trim($request->validated('note')), $request->user());

        return $this->back($id, $done, 'refunded_success', 'not_verified');
    }

    public function export(Request $request)
    {
        $csv = $request->query('format') === 'csv';

        return Excel::download(
            new DonationsExport($this->donations->exportRows($request), $csv),
            'donations-'.now()->format('Y-m-d').($csv ? '.csv' : '.xlsx'),
            $csv ? ExcelFormat::CSV : ExcelFormat::XLSX,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function gridData(Request $request): array
    {
        $request->merge(['per_page' => getPerPageForModule(config('donation.donation.name'), $request->get('per_page'))]);
        $activeMenuId = getActiveMenuId($request, 'admin.donation.index');

        return [
            'request' => $request,
            'collection' => $this->donations->pagination($request),
            'filters' => $this->donations->getFilters($request),
            'totals' => $this->donations->totalsFor($request),
            'columns' => getColumnObject()->getColumns($activeMenuId),
            'activeMenuId' => $activeMenuId,
            'mismatch' => DonationIntegrityCheck::currentMismatch(),
        ];
    }

    private function privateImage(?string $path): Response
    {
        abort_unless($path !== null && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function back(int $id, bool $done, string $success, string $failure = 'not_pending'): RedirectResponse
    {
        return redirect()->route('admin.donation.view', updateUrlParams([$id]))->with(
            $done ? 'success' : 'error',
            trans('donation::donation.messages.'.($done ? $success : $failure)),
        );
    }
}
