<?php

use Modules\Settings\Repositories\SettingsRepository;
use Modules\Theme\Support\SiteLayoutData;

it('renders the admin login page when the website settings row is missing', function () {
    $this->get(route('backend_login', updateUrlParams()))->assertOk()->assertDontSee('max-height:72px');
});

it('shows the website logo on the admin login page when one is uploaded', function () {
    setModuleSettings('website', ['logo' => 'admin-logo-test.png']);
    $dir = public_path('storage/website');
    @mkdir($dir, 0777, true);
    file_put_contents($dir.'/admin-logo-test.png', 'x');

    try {
        $this->get(route('backend_login', updateUrlParams()))->assertOk()->assertSee('/storage/website/admin-logo-test.png');
    } finally {
        @unlink($dir.'/admin-logo-test.png');
    }
});

it('returns no logo, instead of failing, when the settings repository breaks', function () {
    app()->bind(SettingsRepository::class, fn () => throw new RuntimeException('down'));

    expect(SiteLayoutData::logoUrl())->toBeNull();
});
