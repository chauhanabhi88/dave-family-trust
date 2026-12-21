<?php

use Modules\Settings\Repositories\SettingsRepository;

beforeEach(function () {
    $this->envDirectory = sys_get_temp_dir().'/trust-env-'.uniqid();
    mkdir($this->envDirectory);
    file_put_contents($this->envDirectory.'/.env', "MAIL_HOST=smtp.old.example\nMAIL_PASSWORD=s3cret-value\nAPP_NAME=Trust\n");
    $this->originalEnvironmentPath = app()->environmentPath();
    app()->useEnvironmentPath($this->envDirectory);
});

afterEach(function () {
    app()->useEnvironmentPath($this->originalEnvironmentPath);
    unlink($this->envDirectory.'/.env');
    rmdir($this->envDirectory);
});

it('leaves a masked password as it is, even when env() cannot read it', function () {
    app(SettingsRepository::class)->setEnvironmentValues(['MAIL_HOST' => 'smtp.new.example', 'MAIL_PASSWORD' => '************']);

    expect(file_get_contents($this->envDirectory.'/.env'))
        ->toContain('MAIL_HOST=smtp.new.example', 'MAIL_PASSWORD=s3cret-value', 'APP_NAME=Trust');
});

it('does not touch the file when the only value is a masked password', function () {
    $before = file_get_contents($this->envDirectory.'/.env');

    expect(app(SettingsRepository::class)->setEnvironmentValues(['MAIL_PASSWORD' => '************']))->toBeTrue()
        ->and(file_get_contents($this->envDirectory.'/.env'))->toBe($before);
});

it('still writes a password that was typed in', function () {
    app(SettingsRepository::class)->setEnvironmentValues(['MAIL_PASSWORD' => 'new-secret']);

    expect(file_get_contents($this->envDirectory.'/.env'))->toContain('MAIL_PASSWORD=new-secret')->not->toContain('s3cret-value');
});
