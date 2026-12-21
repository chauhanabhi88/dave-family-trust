<?php

namespace Modules\Member\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/**
 * One sheet of member data. Most values were typed by members, so every cell is written as
 * plain text and never as a formula.
 */
class MemberSheet extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithTitle
{
    /**
     * @param  list<string>  $columns  column keys; headings are their title-cased form, which the import reads back
     * @param  list<list<mixed>>  $rows
     */
    public function __construct(
        private string $title,
        private array $columns,
        private array $rows,
        private bool $csv = false,
    ) {}

    public function title(): string
    {
        return $this->title;
    }

    public function headings(): array
    {
        return array_map(fn (string $column) => ucwords(str_replace('_', ' ', $column)), $this->columns);
    }

    public function array(): array
    {
        return $this->csv
            ? array_map(fn (array $row) => array_map($this->neutralize(...), $row), $this->rows)
            : $this->rows;
    }

    public function bindValue(Cell $cell, $value): bool
    {
        $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

        return true;
    }

    /**
     * A CSV has no cell types, so a value a spreadsheet would run as a formula is quoted.
     * Plain phone numbers such as "+91 98..." are left alone.
     */
    private function neutralize(mixed $value): string
    {
        $value = (string) $value;

        if (preg_match('/^[=+\-@\t\r]/', $value) && ! preg_match('/^\+[0-9\s\-]+$/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
