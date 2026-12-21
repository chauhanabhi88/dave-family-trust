<?php

use Illuminate\Support\Facades\DB;
use Modules\Directory\Database\Seeders\IndiaDirectorySeeder;
use Modules\Directory\Models\DirectoryCountry;
use Modules\Directory\Models\DirectoryCountryState;

beforeEach(fn () => $this->seed(IndiaDirectorySeeder::class));

it('seeds India and all 36 states and union territories', function () {
    expect(DirectoryCountry::where('code', 'IN')->value('is_allowed_country'))->toEqual(config('core.yes'))
        ->and(DirectoryCountryState::where('country', 'IN')->count())->toBe(36)
        ->and(DirectoryCountry::count())->toBe(count(IndiaDirectorySeeder::COUNTRIES));
});

it('creates no duplicates and leaves admin edits alone on a second run', function () {
    DB::table('directory_country_translation')
        ->where('directory_country_id', DirectoryCountry::where('code', 'IN')->value('id'))
        ->update(['name' => 'Bharat']);
    $rows = fn () => [
        DB::table('directory_country')->count(), DB::table('directory_country_translation')->count(),
        DB::table('directory_state')->count(), DB::table('directory_state_translation')->count(),
        DB::table('directory_currency_setup')->count(),
    ];
    $before = $rows();

    $this->seed(IndiaDirectorySeeder::class);

    expect($rows())->toBe($before)
        ->and(getCountryNameByCode('IN'))->toBe('Bharat');
});

it('looks a state up by country and code', function () {
    expect(getStateName('IN', 'GJ'))->toBe('Gujarat')
        ->and(getStateName('IN', 'ZZ'))->toBeNull()
        ->and(getStateName('KE', 'GJ'))->toBeNull()
        ->and(getStateName('IN', null))->toBeNull()
        ->and(getCountryStates('IN'))->toHaveCount(36)
        ->and(getCountryStates('KE'))->toHaveCount(0)
        ->and(getAllowedCountriesOptions())->toHaveKey('IN', 'India');
});
