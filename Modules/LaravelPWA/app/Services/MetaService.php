<?php

namespace Modules\LaravelPWA\Services;

/**
 * Backs the `@laravelPWA` Blade directive. The site layout includes `laravelpwa::meta` itself.
 */
class MetaService
{
    public function render(): string
    {
        return "<?php echo \$__env->make('laravelpwa::meta')->render(); ?>";
    }
}
