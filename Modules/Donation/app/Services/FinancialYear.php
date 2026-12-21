<?php

namespace Modules\Donation\Services;

use Carbon\CarbonInterface;

/**
 * The Indian financial year, April to March.
 */
class FinancialYear
{
    public static function for(CarbonInterface $date): string
    {
        $start = $date->month >= 4 ? $date->year : $date->year - 1;

        return sprintf('%d-%02d', $start, ($start + 1) % 100);
    }
}
