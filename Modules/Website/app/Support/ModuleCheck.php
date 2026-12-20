<?php

namespace Modules\Website\Support;

use Nwidart\Modules\Facades\Module;

/**
 * Optional modules (Management, Donation) may not exist yet. Module::isEnabled() throws for an
 * unknown module, so ask `find()` first.
 */
class ModuleCheck
{
    public static function enabled(string $name): bool
    {
        $module = Module::find($name);

        return $module !== null && $module->isEnabled();
    }
}
