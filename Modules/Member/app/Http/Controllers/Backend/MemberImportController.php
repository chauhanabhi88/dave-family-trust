<?php

namespace Modules\Member\Http\Controllers\Backend;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Member\Exports\MembersExport;
use Modules\Member\Exports\MemberSheet;
use Modules\Member\Imports\MembersImporter;

/**
 * Upload, preview, confirm. The uploaded list is personal data, so it is kept on the private
 * disk only until the import has run.
 */
class MemberImportController extends BackendController
{
    private const FOLDER = 'member/imports';

    public function __construct(private MembersImporter $importer)
    {
        parent::__construct();
    }

    public function index()
    {
        return view('member::backend.import.index', ['rows' => null, 'token' => null, 'updateExisting' => true]);
    }

    public function preview(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120']]);
        $disk = Storage::disk('local');

        // Files from previews that were never confirmed.
        foreach ($disk->files(self::FOLDER) as $old) {
            if ($disk->lastModified($old) < now()->subDay()->getTimestamp()) {
                $disk->delete($old);
            }
        }

        $extension = strtolower($request->file('file')->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv';
        $token = bin2hex(random_bytes(16)).'.'.$extension;
        $disk->putFileAs(self::FOLDER, $request->file('file'), $token);

        $updateExisting = $request->boolean('update_existing');

        try {
            $rows = $this->importer->analyse($disk->path(self::FOLDER.'/'.$token), $updateExisting);
        } catch (\Throwable $e) {
            $disk->delete(self::FOLDER.'/'.$token);

            return redirect()->route('admin.member.import', updateUrlParams())->with('error', $e->getMessage());
        }

        return view('member::backend.import.index', compact('rows', 'token', 'updateExisting'));
    }

    public function run(Request $request): RedirectResponse
    {
        $validated = $request->validate(['token' => ['required', 'regex:/^[0-9a-f]{32}\.(xlsx|csv)$/']]);
        $disk = Storage::disk('local');
        $path = self::FOLDER.'/'.$validated['token'];

        if (! $disk->exists($path)) {
            return redirect()->route('admin.member.import', updateUrlParams())->with('error', trans('member::import.expired'));
        }

        set_time_limit(0);
        $updateExisting = $request->boolean('update_existing');
        $summary = $this->importer->run($disk->path($path), (int) $request->user()->id, $request->boolean('send_password_links'), $updateExisting);
        $disk->delete($path);

        $message = trans('member::import.'.($updateExisting ? 'done_with_updates' : 'done'), $summary);

        return redirect()->route('admin.member.index', updateUrlParams())->with('success', $message);
    }

    public function sample()
    {
        $profile = array_slice(MembersExport::PROFILE_COLUMNS, 0, -4);
        $example = [
            'id' => '1', 'first_name' => 'Ramesh', 'middle_name' => 'Kantilal', 'last_name' => 'Patel', 'email' => 'ramesh@example.com',
            'mobile' => '9876543210', 'gender' => 'Male', 'date_of_birth' => '15-08-1975',
            'occupation' => 'Business',
            'family_number' => '1', 'gotra' => 'Gautam', 'marital_status' => 'Married',
            'home_address' => '11, Prabhu Residency, Raiya Road', 'alternate_mobile' => '9876543211',
        ];

        return Excel::download(new class($profile, array_map(fn (string $column) => $example[$column] ?? '', $profile)) implements WithMultipleSheets
        {
            public function __construct(private array $columns, private array $row) {}

            public function sheets(): array
            {
                return [
                    new MemberSheet('members', $this->columns, [$this->row]),
                    new MemberSheet('family', MembersExport::FAMILY_COLUMNS, [['1', 'Ramesh Patel', 'Sita Patel', 'Wife', '', '02-03-1978', 'Married', 'M.A.', 'Homemaker']]),
                ];
            }
        }, 'members-sample.xlsx');
    }
}
