<?php

namespace Modules\Member\Imports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Modules\Customer\Models\Customer;
use Modules\Member\Jobs\SendPasswordSetupLinks;
use Modules\Member\Services\MemberActivity;
use Modules\Member\Services\MemberRegistrar;
use Modules\Member\Support\LocationOptions;
use Modules\Member\Support\ProfileRules;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * One-time import of the Trust's existing member list (xlsx or csv, in the export's layout).
 * Imported members are approved; anyone without an email address is listed but cannot log in.
 */
class MembersImporter
{
    public function __construct(
        private MemberRegistrar $registrar,
        private MemberActivity $activity,
        private LocationOptions $locations,
    ) {}

    /**
     * Check every row without saving anything.
     *
     * @return list<array{line: int, name: string, email: string, status: string, errors: list<string>, data: array<string, mixed>, family: list<array<string, mixed>>}>
     */
    public function analyse(string $path): array
    {
        [$rows, $family] = $this->read($path);

        $emails = $rows->pluck('email')->filter()->map(fn ($email) => mb_strtolower($email));
        $existing = Customer::withTrashed()->whereIn('email', $emails)->pluck('email')
            ->map(fn (string $email) => mb_strtolower($email))->flip();
        $seen = [];
        $result = [];
        $failed = 0;

        foreach ($rows as $index => $row) {
            $data = $this->normalize($row);
            $email = mb_strtolower((string) $data['email']);
            $relatives = $family->get((string) ($row['id'] ?? ''), collect())->map(fn (array $item) => $this->normalizeRelative($item))->values()->all();

            $errors = $this->validate($data, $relatives);
            $status = $errors === [] ? 'create' : 'fail';

            if ($status === 'create' && $email !== '' && (isset($existing[$email]) || isset($seen[$email]))) {
                $status = 'skip';
                $errors = [trans('member::import.duplicate')];
            }
            $seen[$email] = true;

            if ($status === 'fail' && ++$failed > config('member.import_max_errors')) {
                throw new \RuntimeException(trans('member::import.too_many_errors', ['max' => config('member.import_max_errors')]));
            }

            $result[] = [
                'line' => $index + 2,
                'name' => trim($data['first_name'].' '.$data['last_name']),
                'email' => (string) $data['email'],
                'status' => $status,
                'errors' => $errors,
                'data' => $data,
                'family' => $relatives,
            ];
        }

        return $result;
    }

    /**
     * Create the rows that pass the checks, each in its own transaction.
     *
     * @return array{created: int, skipped: int, failed: int}
     */
    public function run(string $path, int $adminId, bool $sendPasswordLinks = false): array
    {
        $rows = $this->analyse($path);
        $summary = ['created' => 0, 'skipped' => 0, 'failed' => 0];
        $emails = [];
        // Nobody ever knows this password, so one hash serves the whole file.
        $password = Hash::make(Str::random(40));
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'trust';

        foreach ($rows as $row) {
            if ($row['status'] !== 'create') {
                $summary[$row['status'] === 'skip' ? 'skipped' : 'failed']++;

                continue;
            }

            try {
                DB::transaction(function () use ($row, $password, $host) {
                    $this->create($row['data'], $row['family'], $password, $host);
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

        $this->activity->log($adminId, 'imported', "Imported members: {$summary['created']} created, {$summary['skipped']} skipped, {$summary['failed']} failed");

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
            'last_name' => $data['last_name'],
            'email' => $email,
            'contact_number' => $data['contact_number'],
            'password' => $password,
            'status' => config('core.enabled'),
            'is_new' => config('customer.is_new.no'),
        ]);
        $customer->forceFill(['email_verified_at' => now()])->save();

        $values = ProfileRules::values($data);
        unset($values['first_name'], $values['last_name'], $values['contact_number']);

        $profile = $this->registrar->approved($customer);
        $profile->fill(array_filter($values, fn ($value) => $value !== null));
        $profile->imported_at = now();
        $profile->save();

        foreach ($family as $order => $relative) {
            $profile->family()->create($relative + ['sort_order' => $order + 1]);
        }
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

        $countries = $this->locations->countries();
        $country = $this->code($text('country') ?? 'IN', $countries) ?? $text('country');
        $states = collect($this->locations->statesByCountry()[$country] ?? [])->pluck('name', 'code')->all();

        $data = [
            'first_name' => (string) $text('first_name'),
            'last_name' => (string) $text('last_name'),
            'email' => $text('email'),
            'contact_number' => $text('mobile') ?? $text('contact_number'),
            'gender' => $this->gender($text('gender')),
            'date_of_birth' => $this->date($row['date_of_birth'] ?? null),
            'country_code' => $country,
            'state_code' => $text('state') ? ($this->code($text('state'), $states) ?? $text('state')) : null,
        ];

        foreach (['location', 'city', 'education', 'occupation', 'designation', 'employer_name', 'business_address', 'business_phone', 'about_me'] as $field) {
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

        return [
            'name' => trim(strip_tags((string) ($row['name'] ?? ''))),
            // "Daughter-in-law" and "daughter_in_law" both slug to the code.
            'relationship' => $relationship,
            'date_of_birth' => $this->date($row['date_of_birth'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $family
     * @return list<string>
     */
    private function validate(array $data, array $family): array
    {
        $rules = ProfileRules::member((string) $data['country_code']);
        unset($rules['photo'], $rules['remove_photo']);
        // Old records are often incomplete: only the name is required here.
        $rules['contact_number'] = ['nullable', 'regex:'.ProfileRules::PHONE];
        $rules['email'] = ['nullable', 'email:rfc', 'max:191'];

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

    /**
     * Accept a code or a name.
     *
     * @param  array<string, string>  $options  code => name
     */
    private function code(string $value, array $options): ?string
    {
        foreach ($options as $code => $name) {
            if (strcasecmp($value, (string) $code) === 0 || strcasecmp($value, $name) === 0) {
                return (string) $code;
            }
        }

        return null;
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
