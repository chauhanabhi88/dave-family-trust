<?php

namespace Modules\Donation\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Modules\Donation\Models\Donation;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/**
 * The accounts export. Names and addresses are typed by the public, so every text cell is written
 * as text and never as a formula; only the amount is a number.
 */
class DonationsExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings
{
    /**
     * @var list<string>
     */
    private const COLUMNS = [
        'reference', 'receipt_no', 'payment_date', 'verified_at', 'donor_name', 'donor_email', 'donor_phone',
        'donor_address', 'amount', 'payment_method', 'upi_reference', 'status', 'verified_by', 'receipt_emailed_at', 'story',
    ];

    /**
     * @param  Collection<int, Donation>  $donations
     */
    public function __construct(private Collection $donations, private bool $csv = false) {}

    public function headings(): array
    {
        return array_map(fn (string $column) => trans('donation::donation.labels.'.$column), self::COLUMNS);
    }

    public function array(): array
    {
        $time = fn ($value) => $value?->timezone(config('donation.timezone'))->format('d-m-Y H:i') ?? '';

        return $this->donations->map(function (Donation $donation) use ($time) {
            $row = [
                $donation->reference,
                (string) $donation->receipt_no,
                $donation->payment_date->format('d-m-Y'),
                $time($donation->verified_at),
                $donation->donor_name,
                $donation->donor_email,
                $donation->donor_phone,
                (string) $donation->donor_address,
                (float) $donation->amount,
                $donation->payment_method_label,
                (string) $donation->upi_reference,
                $donation->status_label,
                (string) $donation->verifier?->name,
                $time($donation->receipt_emailed_at),
                $donation->story ? trans('core::core.labels.yes') : trans('core::core.labels.no'),
            ];

            // A CSV has no cell types, so a value a spreadsheet would run as a formula is quoted.
            return $this->csv
                ? array_map(fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value, $row)
                : $row;
        })->all();
    }

    public function bindValue(Cell $cell, $value): bool
    {
        $cell->setValueExplicit($value, is_float($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);

        return true;
    }
}
