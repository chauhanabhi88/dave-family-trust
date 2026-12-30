<?php

namespace Modules\Member\Imports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Modules\Customer\Models\Customer;
use Modules\Customer\Repositories\CustomerRepository;
use Modules\Member\Jobs\SendPasswordSetupLinks;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Services\MemberActivity;
use Modules\Member\Services\MemberRegistrar;
use Modules\Member\Services\ProfileSnapshot;
use Modules\Member\Support\ProfileRules;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Import of the Trust's member list (xlsx or csv, in the export's layout). New members are
 * approved; anyone without an email address is listed but cannot log in. When asked to, rows
 * about members already saved update them; otherwise those rows are skipped.
 */
class MembersImporter
{
    public function __construct(
        private MemberRegistrar $registrar,
        private MemberActivity $activity,
        private ProfileSnapshot $snapshot,
        private CustomerRepository $customers,
    ) {}

    /**
     * Check every row without saving anything.
     *
     * @return list<array{line: int, name: string, email: string, status: string, errors: list<string>, changes: list<string>, update: array<string, mixed>|null, data: array<string, mixed>, family: list<array<string, mixed>>}>
     */
    public function analyse(string $path, bool $updateExisting = false): array
    {
        [$rows, $family] = $this->read($path);

        $emails = $rows->pluck('email')->filter()->map(fn ($email) => mb_strtolower($email));
        $existing = Customer::withTrashed()->whereIn('email', $emails)->pluck('email')
            ->map(fn (string $email) => mb_strtolower($email))->flip();
        $members = $updateExisting ? new ExistingMembers($this->snapshot) : null;
        $seen = [];
        $result = [];
        $failed = 0;

        foreach ($rows as $index => $row) {
            $data = $this->normalize($row);
            $email = mb_strtolower((string) $data['email']);
            $relatives = $family->get((string) ($row['id'] ?? ''), collect())->map(fn (array $item) => $this->normalizeRelative($item))->values()->all();

            $errors = $this->validate($data, $relatives);
            $status = $errors === [] ? 'create' : 'fail';
            $repeated = $email !== '' && isset($seen[$email]);
            $id = (string) ($row['id'] ?? '');
            // Family rows without a member id belong to no particular member.
            $match = $members && $status === 'create' && ! $repeated
                ? $members->match($data, $id, $id === '' ? [] : $relatives)
                : null;

            if ($match) {
                ['status' => $status, 'errors' => $errors] = $match;
            } elseif ($status === 'create' && $email !== '' && (isset($existing[$email]) || $repeated)) {
                $status = 'skip';
                $errors = [trans('member::import.duplicate')];
            }
            $seen[$email] = true;

            if ($status === 'fail' && ++$failed > config('member.import_max_errors')) {
                throw new \RuntimeException(trans('member::import.too_many_errors', ['max' => config('member.import_max_errors')]));
            }

            $result[] = [
                'line' => $index + 2,
                'name' => Customer::joinName($data['first_name'], $data['middle_name'], $data['last_name']),
                'email' => (string) $data['email'],
                'status' => $status,
                'errors' => $errors,
                'changes' => $match['changes'] ?? [],
                'update' => $match['update'] ?? null,
                'data' => $data,
                'family' => $relatives,
            ];
        }

        return $result;
    }

    /**
     * Save the rows that pass the checks, each in its own transaction.
     *
     * @return array{created: int, updated: int, unchanged: int, skipped: int, failed: int}
     */
    public function run(string $path, int $adminId, bool $sendPasswordLinks = false, bool $updateExisting = false): array
    {
        $rows = $this->analyse($path, $updateExisting);
        $summary = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0, 'failed' => 0];
        $emails = [];
        // A configured default is hashed once for the whole file; without one, each member
        // gets a unique random password below, so no two share a hash and no known password
        // is stored. Imported members reach their account through a set-password link.
        $configuredDefault = (string) config('member.default_password');
        $sharedPasswordHash = $configuredDefault !== '' ? Hash::make($configuredDefault) : null;
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'trust';

        foreach ($rows as $row) {
            if ($row['status'] === 'update') {
                try {
                    DB::transaction(fn () => $this->update($row['update'], $adminId));
                    $summary['updated']++;
                } catch (\Throwable $e) {
                    report($e);
                    $summary['failed']++;
                }

                continue;
            }
            if ($row['status'] !== 'create') {
                $summary[['skip' => 'skipped', 'unchanged' => 'unchanged', 'fail' => 'failed'][$row['status']]]++;

                continue;
            }

            try {
                DB::transaction(function () use ($row, $sharedPasswordHash, $host) {
                    $this->create($row['data'], $row['family'], $sharedPasswordHash ?? Hash::make(Str::random(40)), $host);
                });
                $summary['created']++;
                if ($row['email'] !== '') {
                    $emails[] = $row['email'];
                }
            } catch (\Throwable $e) {
                report($e);
                $summary['failed']++;
            }
        }

        if ($sendPasswordLinks) {
            foreach (array_chunk($emails, 25) as $batch) {
                SendPasswordSetupLinks::dispatch($batch);
            }
        }

        if ($summary['updated'] > 0) {
            $this->customers->flushCache(config('customer.cache.name'));
        }

        $updated = $updateExisting ? "{$summary['updated']} updated, {$summary['unchanged']} unchanged, " : '';
        $this->activity->log($adminId, 'imported', "Imported members: {$summary['created']} created, {$updated}{$summary['skipped']} skipped, {$summary['failed']} failed");

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $family
     */
    private function create(array $data, array $family, string $password, string $host): void
    {
        $email = $data['email'] ?: 'noemail+'.Str::lower(Str::random(10)).'@'.$host.config('member.placeholder_email_suffix');

        $customer = Customer::create([
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'],
            'last_name' => $data['last_name'],
            'email' => $email,
            'contact_number' => $data['contact_number'],
            'password' => $password,
            'status' => config('core.enabled'),
            'is_new' => config('customer.is_new.no'),
        ]);
        // Imported members were given a password they did not choose, so make them set their own.
        $customer->forceFill(['email_verified_at' => now(), 'must_change_password' => config('core.yes')])->save();

        $values = ProfileRules::values($data);
        unset($values['first_name'], $values['middle_name'], $values['last_name'], $values['contact_number']);

        $profile = $this->registrar->approved($customer);
        $profile->fill(array_filter($values, fn ($value) => $value !== null));
        $profile->family_number = $data['family_number'];
        $profile->imported_at = now();
        $profile->save();

        foreach ($family as $order => $relative) {
            $profile->family()->create($relative + ['sort_order' => $order + 1]);
        }
    }

    /**
     * Write only what differs. Account status, password, photos and relatives missing from the
     * file are left alone.
     *
     * @param  array{profile_id: int, customer: array<string, mixed>, profile: array<string, mixed>, family: list<array{id: int|null, data: array<string, mixed>}>}  $update
     */
    private function update(array $update, int $adminId): void
    {
        $profile = MemberProfile::query()->lockForUpdate()->findOrFail($update['profile_id']);
        $customer = $profile->customer ?? throw new \RuntimeException("Member profile #{$profile->id} has no account.");

        $customer->forceFill($update['customer'])->save();
        $profile->fill($update['profile'])->save();

        $order = (int) $profile->family()->max('sort_order');
        foreach ($update['family'] as ['id' => $id, 'data' => $data]) {
            if ($id === null) {
                $profile->family()->create($data + ['sort_order' => ++$order]);
            } else {
                $profile->family()->findOrFail($id)->update($data);
            }
        }

        $fields = array_keys($update['customer'] + $update['profile'] + ($update['family'] === [] ? [] : ['family' => true]));
        $this->activity->log($adminId, 'edited', 'Updated member #'.$customer->id.' from import: '.implode(', ', $fields));
    }

    /**
     * @return array{0: Collection<int, array<string, mixed>>, 1: Collection<string, Collection<int, array<string, mixed>>>}
     */
    private function read(string $path): array
    {
        $book = IOFactory::load($path);
        $members = $this->table($book->getSheet(0));

        if ($members->isNotEmpty() && ! array_key_exists('first_name', $members->first())) {
            throw new \RuntimeException(trans('member::import.bad_headings'));
        }

        $sheet = $book->getSheetByName('family');
        $family = $sheet ? $this->table($sheet)->groupBy(fn (array $row) => (string) ($row['member_id'] ?? '')) : collect();

        return [$members, $family];
    }

    /**
     * @return Collection<int, array<string, mixed>> rows keyed by the slugged heading
     */
    private function table(Worksheet $sheet): Collection
    {
        $rows = $sheet->toArray(null, true, false, false);
        $headings = array_map(fn ($heading) => Str::slug((string) $heading, '_'), array_shift($rows) ?? []);

        return collect($rows)
            ->filter(fn (array $row) => collect($row)->filter(fn ($cell) => $cell !== null && $cell !== '')->isNotEmpty())
            ->map(fn (array $row) => collect($headings)
                ->mapWithKeys(fn (string $heading, int $i) => [$heading => is_string($row[$i] ?? null) ? trim(ltrim($row[$i], "'")) : ($row[$i] ?? null)])
                ->all())
            ->values();
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        $text = fn (string $key) => ($value = trim(strip_tags((string) ($row[$key] ?? '')))) === '' ? null : $value;

        $data = [
            'first_name' => (string) $text('first_name'),
            'middle_name' => $text('middle_name'),
            'last_name' => (string) $text('last_name'),
            'email' => $text('email'),
            'contact_number' => $text('mobile') ?? $text('contact_number'),
            'gender' => $this->gender($text('gender')),
            'date_of_birth' => $this->date($row['date_of_birth'] ?? null),
            'marital_status' => $this->maritalStatus($text('marital_status')),
            'family_number' => $text('family_number'),
        ];

        foreach (['gotra', 'home_address', 'alternate_mobile', 'education', 'occupation', 'designation', 'employer_name', 'business_address', 'business_phone', 'about_me'] as $field) {
            $data[$field] = $text($field);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeRelative(array $row): array
    {
        $relationship = Str::slug((string) ($row['relationship'] ?? ''), '_');

        $text = fn (string $key) => ($value = trim(strip_tags((string) ($row[$key] ?? '')))) === '' ? null : $value;

        return [
            'name' => trim(strip_tags((string) ($row['name'] ?? ''))),
            // "Daughter-in-law" and "daughter_in_law" both slug to the code.
            'relationship' => $relationship,
            'date_of_birth' => $this->date($row['date_of_birth'] ?? null),
            'marital_status' => $this->maritalStatus($text('marital_status')),
            'education' => $text('education'),
            'occupation' => $text('occupation'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $family
     * @return list<string>
     */
    private function validate(array $data, array $family): array
    {
        $rules = ProfileRules::member();
        unset($rules['photo'], $rules['remove_photo']);
        // Old records are often incomplete: only the name is required here.
        $rules['contact_number'] = ['nullable', 'regex:'.ProfileRules::PHONE];
        $rules['email'] = ['nullable', 'email:rfc', 'max:191'];
        $rules['family_number'] = ['nullable', 'integer', 'min:1', 'max:999999'];

        $errors = Validator::make($data, $rules, [], ProfileRules::attributes())->errors()->all();

        foreach ($family as $relative) {
            $rules = ProfileRules::family();
            unset($rules['photo'], $rules['remove_photo']);
            foreach (Validator::make($relative, $rules, [], ProfileRules::attributes())->errors()->all() as $error) {
                $errors[] = trans('member::import.family_error', ['name' => $relative['name'], 'error' => $error]);
            }
        }

        return $errors;
    }

    private function gender(?string $value): int|string|null
    {
        if ($value === null) {
            return null;
        }

        foreach (config('member.genders') as $key => $code) {
            if ($value === (string) $key || strcasecmp($value, $code) === 0 || strcasecmp($value, $code[0]) === 0) {
                return $key;
            }
        }

        return $value;
    }

    /**
     * A number, the English word, or the wording of the printed family book.
     */
    private function maritalStatus(?string $value): int|string|null
    {
        if ($value === null) {
            return null;
        }

        $book = ['અપરણિત' => 1, 'પરણિત' => 2];
        foreach (config('member.marital_statuses') as $key => $code) {
            if ($value === (string) $key || strcasecmp($value, $code) === 0) {
                return $key;
            }
        }

        return $book[$value] ?? $value;
    }

    /**
     * An Excel date, d-m-Y, d/m/Y or Y-m-d. Anything else is returned as typed so it fails validation.
     */
    private function date(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        foreach (['d-m-Y', 'd/m/Y', 'Y-m-d'] as $format) {
            if (Carbon::canBeCreatedFromFormat((string) $value, $format)) {
                return Carbon::createFromFormat($format, (string) $value)->format('Y-m-d');
            }
        }

        return (string) $value;
    }
}
