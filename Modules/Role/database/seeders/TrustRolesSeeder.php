<?php

namespace Modules\Role\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Role\Models\Role;
use Nwidart\Modules\Facades\Module;

/**
 * The Trust Admin and Committee Editor roles, from config/trust_roles.php.
 *
 * Run by hand (`php artisan module:seed Role --class=TrustRolesSeeder`), never as part of the
 * module's default seeding. It only adds permissions and never touches the master admin role.
 */
class TrustRolesSeeder extends Seeder
{
    public function run(): void
    {
        $available = $this->availableKeys();

        foreach (require __DIR__.'/../../config/trust_roles.php' as $slug => $definition) {
            $role = Role::where('slug', $slug)->first() ?? new Role(['slug' => $slug, 'name' => $definition['name']]);

            $current = json_decode((string) $role->permissions, true) ?: [];
            $role->permissions = json_encode(array_values(array_unique(array_merge($current, $this->expand($definition['permissions'], $available)))));

            if ($slug === 'admin' && $role->name === 'Admin') {
                $role->name = $definition['name'];
            }

            $role->save();
        }
    }

    /**
     * @return list<string>
     */
    protected function availableKeys(): array
    {
        $keys = [];

        foreach (Module::allEnabled() as $module) {
            $path = $module->getPath().'/config/permissions.php';

            if (! is_file($path)) {
                continue;
            }

            foreach (require $path as $group) {
                $keys = array_merge($keys, array_keys($group));
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @param  list<string>  $patterns
     * @param  list<string>  $available
     * @return list<string>
     */
    protected function expand(array $patterns, array $available): array
    {
        return array_values(array_filter($available, function (string $key) use ($patterns) {
            foreach ($patterns as $pattern) {
                if ($key === $pattern || (str_ends_with($pattern, '.*') && str_starts_with($key, substr($pattern, 0, -1)))) {
                    return true;
                }
            }

            return false;
        }));
    }
}
