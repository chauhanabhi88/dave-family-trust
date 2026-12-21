<?php

namespace Modules\Directory\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Directory\Models\DirectoryCountry;
use Modules\Directory\Models\DirectoryCountryState;

/**
 * The countries Trust members live in, plus India's states and union territories.
 *
 * Safe to run again: rows are matched by code, and a name or an "allowed" flag the Trust has
 * changed in the admin is left alone. Deliberately not called from DirectoryDatabaseSeeder,
 * whose currency insert is not repeatable.
 */
class IndiaDirectorySeeder extends Seeder
{
    /**
     * @var array<string, array{0: string, 1: string}> ISO2 => [ISO3, English name]
     */
    public const COUNTRIES = [
        'IN' => ['IND', 'India'],
        'US' => ['USA', 'United States'],
        'GB' => ['GBR', 'United Kingdom'],
        'CA' => ['CAN', 'Canada'],
        'AU' => ['AUS', 'Australia'],
        'AE' => ['ARE', 'United Arab Emirates'],
        'KE' => ['KEN', 'Kenya'],
        'UG' => ['UGA', 'Uganda'],
        'TZ' => ['TZA', 'Tanzania'],
        'NZ' => ['NZL', 'New Zealand'],
        'SG' => ['SGP', 'Singapore'],
    ];

    public function run(): void
    {
        foreach (self::COUNTRIES as $code => [$iso3, $name]) {
            $country = DirectoryCountry::firstOrCreate(
                ['code' => $code],
                ['iso2_code' => $code, 'iso3_code' => $iso3, 'is_allowed_country' => config('core.yes')]
            );
            $this->ensureEnglishName($country, $name);
        }

        foreach (require __DIR__.'/data/india_states.php' as $code => $name) {
            $state = DirectoryCountryState::firstOrCreate(['country' => 'IN', 'code' => $code]);
            $this->ensureEnglishName($state, $name);
        }

        flushDirectoryCache();
    }

    private function ensureEnglishName(DirectoryCountry|DirectoryCountryState $model, string $name): void
    {
        if ($model->translations()->where('locale', 'en')->exists()) {
            return;
        }

        // `locale` is not fillable on the translation models.
        $translation = $model->translations()->make(['name' => $name]);
        $translation->locale = 'en';
        $translation->save();
    }
}
