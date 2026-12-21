<?php

namespace Modules\Member\Support;

use Modules\Directory\Models\DirectoryCountry;
use Modules\Directory\Models\DirectoryCountryState;

/**
 * Country and state choices for the profile forms, read from the Directory module.
 */
class LocationOptions
{
    /**
     * @return array<string, string> code => name, India first
     */
    public function countries(): array
    {
        return DirectoryCountry::query()
            ->where('is_allowed_country', config('core.yes'))
            ->with('translations')
            ->get()
            ->mapWithKeys(fn (DirectoryCountry $country) => [$country->code => (string) $country->name])
            ->sortBy(fn (string $name, string $code) => ($code === 'IN' ? '0' : '1').$name)
            ->all();
    }

    /**
     * @return array<string, list<array{code: string, name: string}>> keyed by country code
     */
    public function statesByCountry(): array
    {
        return DirectoryCountryState::query()
            ->with('translations')
            ->get()
            ->groupBy('country')
            ->map(fn ($states) => $states
                ->map(fn (DirectoryCountryState $state) => ['code' => $state->code, 'name' => (string) $state->name])
                ->sortBy('name')
                ->values()
                ->all())
            ->all();
    }
}
