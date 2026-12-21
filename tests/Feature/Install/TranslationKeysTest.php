<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;

/**
 * Literal translation keys used by the views of one kind, that have no English text.
 *
 * @return array<string, string> key => view
 */
function missingTranslationKeys(string $area): array
{
    $missing = [];

    foreach (app('modules')->allEnabled() as $module) {
        if (! File::isDirectory($module->getPath().'/resources/views')) {
            continue;
        }

        foreach (File::allFiles($module->getPath().'/resources/views') as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            $isPublic = str_contains($path, '/frontend/') || str_contains($path, 'Modules/LaravelPWA/');

            if ($isPublic !== ($area === 'public')) {
                continue;
            }

            preg_match_all('/(?:trans|trans_choice|__|@lang)\(\s*([\'"])([a-z_]+::[A-Za-z0-9_.\-]+)\1\s*[,)]/', $file->getContents(), $found);

            foreach ($found[2] as $key) {
                if (! str_ends_with($key, '.') && ! Lang::has($key, 'en')) {
                    $missing[$key] = str_replace(str_replace('\\', '/', base_path()).'/', '', $path);
                }
            }
        }
    }

    return $missing;
}

it('has a text for every translation key the views use', function (string $area) {
    expect(missingTranslationKeys($area))->toBe([]);
})->with(['public', 'admin']);
