<?php

namespace Modules\Member\Console;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Customer\Models\Customer;
use Modules\Customer\Repositories\CustomerRepository;
use Modules\Member\Exports\MembersExport;
use Modules\Member\Exports\MemberSheet;
use Modules\Member\Imports\MembersImporter;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Support\ProfileRules;
use Modules\User\Models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * One-time import of the Trust's printed family book. A PDF is first read by
 * scripts/family_book_ocr.py into a sheet with one row per person in the book's own wording,
 * saved next to it for correction; the import always works from that sheet. The row whose
 * relation is "પોતે" starts a family and becomes the member; the rows under it become that
 * member's family.
 *
 * Nobody is left out because something is missing or unreadable: the value stays blank (or gets a
 * stand-in where one is required) and is listed to be checked.
 *
 * Delete this command, its line in MemberServiceProvider and the script once the book is imported.
 */
class ImportFamilyBook extends Command
{
    private const COLUMNS = [
        'family_number', 'gotra', 'name', 'relation', 'date_of_birth', 'education',
        'marital_status', 'occupation', 'home_address', 'mobiles',
    ];

    private const HEAD = ['પોતે', 'self'];

    /* The book's wording => config('member.relationships') code. English codes are accepted too. */
    private const RELATIONS = [
        'પત્ની' => 'wife', 'પતિ' => 'husband', 'પિતા' => 'father', 'માતા' => 'mother', 'પુત્ર' => 'son',
        'પુત્રી' => 'daughter', 'ભાઈ' => 'brother', 'બહેન' => 'sister', 'બેન' => 'sister', 'દાદા' => 'grandfather',
        'દાદી' => 'grandmother', 'પૌત્ર' => 'grandson', 'પૌત્રી' => 'granddaughter', 'પુત્રવધૂ' => 'daughter_in_law',
        'પુત્રવધુ' => 'daughter_in_law', 'જમાઈ' => 'son_in_law', 'અન્ય' => 'other',
    ];

    private const DIGITS = ['૦' => '0', '૧' => '1', '૨' => '2', '૩' => '3', '૪' => '4', '૫' => '5', '૬' => '6', '૭' => '7', '૮' => '8', '૯' => '9'];

    protected $signature = 'member:import-family-book
        {file? : The book (.pdf), or the sheet made from it (.csv, .xlsx)}
        {--reocr : Read the PDF again, replacing the sheet and any corrections in it}
        {--pages= : Pages of the PDF to read, e.g. 1-5,8 (default: all)}
        {--python=python : Python with pymupdf and pillow}
        {--tesseract= : Path of the Tesseract program}
        {--tessdata= : Folder with guj.traineddata and eng.traineddata}
        {--commit : Save the families; without it nothing is written}
        {--admin= : Id of the admin recorded in the activity log (default: the first admin)}
        {--template= : Write an example sheet to this .csv path and stop}';

    protected $description = 'One-time import of the printed family book into members and their families';

    public function handle(MembersImporter $importer, CustomerRepository $customers): int
    {
        if ($template = $this->option('template')) {
            return $this->writeTemplate($template);
        }

        $file = (string) $this->argument('file');
        if (! is_file($file)) {
            $this->error('Give the path of the PDF or of the sheet made from it.');

            return self::FAILURE;
        }

        $commit = (bool) $this->option('commit');
        if (Str::endsWith(Str::lower($file), '.pdf')) {
            $sheet = preg_replace('/\.pdf$/i', '.family-book.csv', $file);

            if ($this->option('reocr') || ! is_file($sheet)) {
                if (! $this->readPdf($file, $sheet)) {
                    return self::FAILURE;
                }
                // What OCR has just read is never saved unseen.
                $commit = false;
            }
            $this->line("Sheet: {$sheet} (check it against the book and correct it there).");
            $file = $sheet;
        }

        $adminId = (int) ($this->option('admin') ?: User::query()->min('id'));
        if (! User::query()->whereKey($adminId)->exists()) {
            $this->error('No admin with that id.');

            return self::FAILURE;
        }

        [$families, $problems] = $this->families($this->read($file));
        if ($gaps = $this->missingNumbers($families)) {
            $problems[] = 'No family with number '.implode(', ', $gaps).': check those in the book.';
        }

        $imported = array_filter($families, fn (array $family) => $this->alreadyImported($family['head']));
        $new = array_values(array_diff_key($families, $imported));
        foreach ($new as ['head' => $head]) {
            if ($head['family_number'] !== '' && MemberProfile::query()->where('family_number', $head['family_number'])->exists()) {
                $problems[] = "Line {$head['line']}: family number {$head['family_number']} is already used by a member with another name; check it is not the same family.";
            }
        }

        $path = 'member/imports/family-book-'.Str::lower(Str::random(16)).'.xlsx';
        try {
            $this->writeImportFile($new, $path);
            $full = Storage::disk('local')->path($path);

            $ready = 0;
            $people = 0;
            $rejected = [];
            foreach ($new === [] ? [] : $importer->analyse($full) as $index => $row) {
                if ($row['status'] === 'create') {
                    $ready++;
                    $people += 1 + count($row['family']);

                    continue;
                }
                $rejected[] = 'Not imported: family '.$new[$index]['head']['family_number'].' ('.$row['name'].'): '.implode(' ', $row['errors']);
            }

            foreach ([...$problems, ...$rejected] as $message) {
                $this->warn($message);
            }
            $this->info("Families ready: {$ready} ({$people} people). Already imported: ".count($imported)
                .'. To check: '.count($problems).'. Not imported: '.count($rejected).'.');

            if (! $commit) {
                $this->line('Nothing was saved. Run again with --commit to import.');

                return self::SUCCESS;
            }
            if ($ready === 0) {
                return $rejected === [] ? self::SUCCESS : self::FAILURE;
            }

            $summary = $importer->run($full, $adminId);
            $customers->flushCache(config('customer.cache.name'));
            $this->info("Imported {$summary['created']} families.");

            return $summary['created'] === $ready ? self::SUCCESS : self::FAILURE;
        } finally {
            Storage::disk('local')->delete($path);
        }
    }

    private function readPdf(string $pdf, string $sheet): bool
    {
        $command = [$this->option('python'), dirname(__DIR__, 2).'/scripts/family_book_ocr.py', $pdf, $sheet];
        foreach (['pages', 'tesseract', 'tessdata'] as $option) {
            if ($this->option($option)) {
                array_push($command, '--'.$option, $this->option($option));
            }
        }

        $this->line('Reading the PDF. A whole book takes several minutes.');
        $result = Process::forever()->run($command, fn (string $type, string $output) => $this->output->write($output));

        return $result->successful() && is_file($sheet);
    }

    /**
     * @return list<array<string, string>> rows keyed by column, with the sheet line in `line`
     */
    private function read(string $file): array
    {
        $rows = IOFactory::load($file)->getSheet(0)->toArray(null, false, false, false);
        $headings = array_map(fn ($heading) => Str::slug((string) $heading, '_'), array_shift($rows) ?? []);

        if (array_diff(['family_number', 'name', 'relation'], $headings) !== []) {
            throw new \RuntimeException('The first row must hold the column names: '.implode(', ', self::COLUMNS));
        }

        $result = [];
        foreach ($rows as $index => $row) {
            $values = array_fill_keys(self::COLUMNS, '');
            foreach ($headings as $i => $heading) {
                $values[$heading] = trim((string) ($row[$i] ?? ''));
            }
            if (implode('', $values) === '') {
                continue;
            }
            foreach (['family_number', 'date_of_birth', 'mobiles'] as $column) {
                $values[$column] = strtr($values[$column], self::DIGITS);
            }
            $values['family_number'] = ltrim($values['family_number'], '0');
            $result[] = $values + ['line' => $index + 2];
        }

        return $result;
    }

    /**
     * Group the rows by family: every row belongs to the head above it. Only empty table rows
     * and a family repeated in full are left out.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{0: list<array{head: array<string, mixed>, members: list<array<string, mixed>>}>, 1: list<string>}
     */
    private function families(array $rows): array
    {
        $families = [];
        $problems = [];
        $seen = [];
        $current = null;
        $repeated = false;

        foreach ($rows as $row) {
            if ($row['name'].$row['date_of_birth'].$row['education'].$row['occupation'] === '') {
                continue;
            }

            if (in_array(mb_strtolower($row['relation']), self::HEAD, true) || $current === null) {
                if (! in_array(mb_strtolower($row['relation']), self::HEAD, true)) {
                    $problems[] = "Line {$row['line']}: no \"પોતે\" row above it, so this person was taken as the head.";
                }
                $key = $row['family_number'].'|'.$row['name'];
                $repeated = $row['family_number'] !== '' && $row['name'] !== '' && isset($seen[$key]);
                if ($repeated) {
                    $problems[] = "Line {$row['line']}: family {$row['family_number']} of {$row['name']} appears twice; the second copy is left out.";

                    continue;
                }
                $seen[$key] = true;
                $families[] = ['head' => $this->head($row, $problems), 'members' => []];
                $current = array_key_last($families);

                continue;
            }

            if ($repeated) {
                continue;
            }

            $number = $families[$current]['head']['family_number'];
            if ($row['family_number'] !== '' && $number !== '' && $row['family_number'] !== $number) {
                $problems[] = "Line {$row['line']}: has family number {$row['family_number']} but was added to family {$number} above it.";
            }
            $families[$current]['members'][] = $this->relative($row, $problems);
        }

        return [$families, $problems];
    }

    /**
     * The book numbers its families in order, so a gap points to one that was not read.
     *
     * @param  list<array{head: array<string, mixed>, members: list<array<string, mixed>>}>  $families
     * @return list<int>
     */
    private function missingNumbers(array $families): array
    {
        $numbers = array_map('intval', array_filter(array_column(array_column($families, 'head'), 'family_number')));

        // A misread number far out of line would otherwise list thousands.
        if ($numbers === [] || max($numbers) - min($numbers) > 2 * count($numbers) + 20) {
            return [];
        }

        return array_values(array_diff(range(min($numbers), max($numbers)), $numbers));
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $problems
     * @return array<string, mixed>
     */
    private function head(array $row, array &$problems): array
    {
        $words = preg_split('/\s+/u', $row['name'], -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) < 2) {
            $problems[] = "Line {$row['line']}: the head's name is missing or has no surname; \"Unknown\" or \"-\" was put in its place.";
        }
        // As printed in the book: first name, middle (father's or husband's) name, surname.
        $row['first_name'] = mb_substr((string) (array_shift($words) ?? 'Unknown'), 0, 100);
        $row['last_name'] = mb_substr((string) (array_pop($words) ?? '-'), 0, 100);
        $row['middle_name'] = mb_substr(implode(' ', $words), 0, 100);

        if ($row['family_number'] !== '' && (! ctype_digit($row['family_number']) || strlen($row['family_number']) > 6)) {
            $problems[] = "Line {$row['line']}: family number \"{$row['family_number']}\" is not a number and was left blank.";
            $row['family_number'] = '';
        }

        $mobiles = array_values(array_filter(array_map(
            fn (string $mobile) => trim(str_replace('મો.', '', $mobile)),
            preg_split('/[,\/;\n]+/u', $row['mobiles'])
        )));
        $valid = array_values(array_filter($mobiles, fn (string $mobile) => preg_match(ProfileRules::PHONE, $mobile) === 1));
        if (count($valid) !== count($mobiles) || count($valid) > 2) {
            $problems[] = "Line {$row['line']}: only the first two complete mobile numbers were kept.";
        }
        $row['mobile_list'] = array_slice($valid, 0, 2);

        $row['gotra'] = mb_substr($row['gotra'], 0, 100);
        $row['home_address'] = mb_substr($row['home_address'], 0, 500);

        return $this->details($row, $problems, 'before:today');
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $problems
     * @return array<string, mixed>
     */
    private function relative(array $row, array &$problems): array
    {
        if ($row['name'] === '') {
            $problems[] = "Line {$row['line']}: no name; \"Unknown\" was put in its place.";
            $row['name'] = 'Unknown';
        }
        $row['name'] = mb_substr($row['name'], 0, 150);

        $code = self::RELATIONS[$row['relation']] ?? Str::slug($row['relation'], '_');
        if (! in_array($code, config('member.relationships'), true)) {
            $problems[] = "Line {$row['line']}: relation \"{$row['relation']}\" is missing or unknown; \"other\" was used.";
            $code = 'other';
        }
        $row['relationship'] = $code;

        return $this->details($row, $problems, 'before_or_equal:today');
    }

    /**
     * The fields every person has. One that would fail the importer's checks is blanked.
     *
     * @param  array<string, mixed>  $row
     * @param  list<string>  $problems
     * @return array<string, mixed>
     */
    private function details(array $row, array &$problems, string $latest): array
    {
        $row['education'] = mb_substr($row['education'], 0, 150);
        $row['occupation'] = mb_substr($row['occupation'], 0, 150);

        if ($row['date_of_birth'] !== '') {
            $date = $this->date($row['date_of_birth']);
            if ($date === null || Validator::make(['date' => $date], ['date' => [$latest, 'after:1900-01-01']])->fails()) {
                $problems[] = "Line {$row['line']}: date of birth \"{$row['date_of_birth']}\" is not a valid date and was left blank.";
                $date = '';
            }
            $row['date_of_birth'] = $date;
        }

        if ($row['marital_status'] !== '') {
            $known = ['અપરણિત', 'પરણિત', ...array_values(config('member.marital_statuses')), ...array_map('strval', array_keys(config('member.marital_statuses')))];
            if (! in_array(mb_strtolower($row['marital_status']), $known, true)) {
                $problems[] = "Line {$row['line']}: marital status \"{$row['marital_status']}\" is unknown and was left blank.";
                $row['marital_status'] = '';
            }
        }

        return $row;
    }

    /**
     * d-m-Y, d/m/Y or Y-m-d (or an Excel date number) as Y-m-d, or null when it is none of these.
     */
    private function date(string $value): ?string
    {
        if (ctype_digit($value) && strlen($value) === 5) {
            return Date::excelToDateTimeObject((int) $value)->format('Y-m-d');
        }

        foreach (['d-m-Y', 'd/m/Y', 'Y-m-d'] as $format) {
            if (Carbon::canBeCreatedFromFormat($value, $format)) {
                return Carbon::createFromFormat($format, $value)->format('Y-m-d');
            }
        }

        return null;
    }

    /**
     * Members without an email cannot be matched by the importer, so a second run is caught here.
     * Deleted members count too: the import must not bring them back.
     *
     * @param  array<string, mixed>  $head
     */
    private function alreadyImported(array $head): bool
    {
        $name = Customer::joinName($head['first_name'], $head['middle_name'], $head['last_name']);

        return MemberProfile::query()
            ->where('family_number', $head['family_number'] === '' ? null : $head['family_number'])
            ->whereHas('customer', fn ($query) => $query->withTrashed()
                ->whereRaw("CONCAT_WS(' ', first_name, NULLIF(middle_name, ''), last_name) = ?", [$name]))
            ->exists();
    }

    /**
     * The layout MembersImporter reads: a members sheet and a family sheet.
     *
     * @param  list<array{head: array<string, mixed>, members: list<array<string, mixed>>}>  $families
     */
    private function writeImportFile(array $families, string $path): void
    {
        $columns = [
            'id', 'first_name', 'middle_name', 'last_name', 'mobile', 'alternate_mobile', 'date_of_birth', 'family_number',
            'gotra', 'marital_status', 'home_address', 'education', 'occupation',
        ];
        $members = [];
        $relatives = [];

        foreach ($families as $index => ['head' => $head, 'members' => $family]) {
            $values = $head + [
                'id' => $index + 1,
                'mobile' => $head['mobile_list'][0] ?? '',
                'alternate_mobile' => $head['mobile_list'][1] ?? '',
            ];
            $members[] = array_map(fn (string $column) => $values[$column] ?? '', $columns);

            foreach ($family as $relative) {
                $values = $relative + ['member_id' => $index + 1, 'member_name' => $head['name'], 'age' => ''];
                $relatives[] = array_map(fn (string $column) => $values[$column] ?? '', MembersExport::FAMILY_COLUMNS);
            }
        }

        Excel::store(new class([new MemberSheet('members', $columns, $members), new MemberSheet('family', MembersExport::FAMILY_COLUMNS, $relatives)]) implements WithMultipleSheets
        {
            public function __construct(private array $pages) {}

            public function sheets(): array
            {
                return $this->pages;
            }
        }, $path, 'local');
    }

    /**
     * An example family with invented details. The BOM lets Excel show the Gujarati correctly.
     */
    private function writeTemplate(string $path): int
    {
        if (file_exists($path)) {
            $this->error('That file already exists.');

            return self::FAILURE;
        }

        $rows = [
            self::COLUMNS,
            ['૦૧', 'ગૌતમ', 'રમેશભાઈ કાંતિભાઈ દવે', 'પોતે', '૧૫-૦૮-૧૯૭૫', 'B.Com.', 'પરણિત', 'વ્યવસાય', '૧, ઉદાહરણ સોસાયટી, રાજકોટ.', '98765 43210, 98765 43211'],
            ['૦૧', '', 'સીતાબેન રમેશભાઈ દવે', 'પત્ની', '૦૨-૦૩-૧૯૭૮', 'M.A.', 'પરણિત', 'ગૃહિણી', '', ''],
        ];

        $handle = fopen($path, 'w');
        fwrite($handle, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($handle, $row, escape: '');
        }
        fclose($handle);
        $this->info("Example sheet written to {$path}.");

        return self::SUCCESS;
    }
}
