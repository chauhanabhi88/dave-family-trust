<?php

use Illuminate\Support\Facades\File;

/**
 * A section opens only if its click target is a valid selector for one element. A comma or a
 * bracket taken over from the heading (the PWA tab had one) leaves the section shut.
 */
it('can open every section on every settings tab', function () {
    actingAsAdmin();

    $checked = 0;
    foreach (app('modules')->allEnabled() as $module) {
        if (! File::exists($module->getPath().'/config/settings.php')) {
            continue;
        }

        $html = $this->getJson(route('admin.settings.getModuleSetting', ['module' => $module->getLowerName()]))
            ->assertOk()->json('content.html');
        preg_match_all('/data-target="([^"]*)"/', (string) $html, $targets);

        foreach (array_unique($targets[1]) as $target) {
            expect($target)->toMatch('/^#[A-Za-z0-9_-]+$/', $module->getName())
                ->and(substr_count($html, 'id="'.substr($target, 1).'"'))->toBe(1, $module->getName().' '.$target);
            $checked++;
        }
    }

    expect($checked)->toBeGreaterThan(5);
});
