<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Attribute\Database\Seeders as Attribute;
use Modules\Column\Database\Seeders\BaseColumnSeeder;
use Modules\Directory\Database\Seeders\DirectoryDatabaseSeeder;
use Modules\Language\Database\Seeders\LanguageDatabaseSeeder;
use Modules\Menu\Database\Seeders\MemberMenuLabelSeeder;
use Modules\Menu\Database\Seeders\MenuTableSeeder;
use Modules\Menu\Database\Seeders\TrustSidebarSeeder;
use Modules\Role\Database\Seeders\MasterAdminPermissionsSeeder;
use Modules\Role\Database\Seeders\RoleDatabaseSeeder;
use Modules\Role\Database\Seeders\TrustRolesSeeder;
use Modules\Settings\Database\Seeders\SettingsTableSeeder;
use Modules\User\Database\Seeders\UserDatabaseSeeder;
use Nwidart\Modules\Facades\Module;

/**
 * Everything an empty database needs, in the order it needs it:
 *
 *     php artisan migrate --force
 *     php artisan db:seed --class=TrustInstallSeeder --force
 *
 * Every step adds only what is missing, so it can be run again after a deploy.
 */
class TrustInstallSeeder extends Seeder
{
    /**
     * Modules whose own DatabaseSeeder sets up their settings, sidebar rows, columns and crons.
     *
     * @var list<string>
     */
    protected array $modules = [
        'Core', 'Customer', 'Mail', 'Website', 'Banner', 'Block', 'Contact', 'Management',
        'Member', 'Gallery', 'Donation', 'Pages', 'LaravelPWA', 'Theme',
    ];

    public function run(): void
    {
        $this->call([
            SettingsTableSeeder::class,
            LanguageDatabaseSeeder::class,
            RoleDatabaseSeeder::class,
            UserDatabaseSeeder::class,
            Attribute\AAttributeSeeder::class,
            Attribute\BAttributeTranslationSeeder::class,
            Attribute\CAttributeOptionSeeder::class,
            Attribute\DAttributeOptionTranslationSeeder::class,
            DirectoryDatabaseSeeder::class,
            MenuTableSeeder::class,
            MemberMenuLabelSeeder::class,
        ]);

        foreach ($this->modules as $module) {
            if (Module::isEnabled($module)) {
                $this->call("Modules\\{$module}\\Database\\Seeders\\{$module}DatabaseSeeder");
            }
        }

        $this->call([
            TrustRolesSeeder::class,
            TrustSidebarSeeder::class,
            BaseColumnSeeder::class,
            MasterAdminPermissionsSeeder::class,
        ]);
    }
}
