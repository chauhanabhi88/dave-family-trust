<?php

namespace Modules\Donation\Http\Controllers\Backend;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Donation\Models\DonationIntegrityCheck;
use Modules\Donation\Services\PaymentDetailsIntegrity;

class IntegrityController extends BackendController
{
    public function index()
    {
        return view('donation::backend.integrity.index', [
            'checks' => DonationIntegrityCheck::query()->latest('id')->limit(50)->get(),
            'mismatch' => DonationIntegrityCheck::currentMismatch(),
        ]);
    }

    public function run(Request $request, PaymentDetailsIntegrity $integrity): RedirectResponse
    {
        $report = $integrity->check('manual', scanPage: true, adminName: $request->user()?->name);

        return redirect()->route('admin.donation.integrity', updateUrlParams())->with(
            $report->result === DonationIntegrityCheck::MISMATCH ? 'error' : 'success',
            trans('donation::integrity.results.'.$report->result),
        );
    }
}
