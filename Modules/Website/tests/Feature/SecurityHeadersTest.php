<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Modules\Website\Providers\WebsiteServiceProvider;

beforeEach(function () {
    // `npm run dev` leaves `public/hot` behind, and the content policy is off while it exists.
    Vite::useHotFile(storage_path('framework/testing/no-hot-file'));
    // A bare HTML page, so these tests need neither a view nor built assets.
    Route::middleware('web')->get('/__probe/page', fn () => response('<!DOCTYPE html><title>probe</title>'));
});

it('sends the security headers and a report-only content policy on a public page', function () {
    $response = $this->get('/__probe/page')->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeaderMissing('Content-Security-Policy');

    expect($response->headers->get('Content-Security-Policy-Report-Only'))
        ->toContain("default-src 'self'", "worker-src 'self'", "manifest-src 'self'", "img-src 'self' data: blob:", 'https://www.google.com')
        ->not->toContain('razorpay');
});

it('keeps the content policy off the admin panel and off non-html responses', function () {
    $this->get(route('backend_login'))->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeaderMissing('Content-Security-Policy-Report-Only');

    $this->get('/robots.txt')->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeaderMissing('Content-Security-Policy-Report-Only');
});

it('drops the content policy while the Vite dev server is running', function () {
    $hotFile = storage_path('framework/testing/hot-file');
    file_put_contents($hotFile, 'http://localhost:5173');
    Vite::useHotFile($hotFile);

    $this->get('/__probe/page')->assertHeaderMissing('Content-Security-Policy-Report-Only');

    unlink($hotFile);
});

it('leaves a header a controller has already set', function () {
    Route::middleware('web')->get('/__probe/framed', fn () => response('ok')->header('X-Frame-Options', 'DENY'));

    $this->get('/__probe/framed')->assertHeader('X-Frame-Options', 'DENY');
});

it('sends HSTS only for an https request on the live site', function () {
    $this->get('https://localhost/__probe/page')->assertHeaderMissing('Strict-Transport-Security');

    app()->detectEnvironment(fn () => 'production');

    $this->get('http://localhost/robots.txt')->assertHeaderMissing('Strict-Transport-Security');
    $this->get('https://localhost/robots.txt')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

it('generates https links on the live site only', function () {
    $force = new ReflectionMethod(WebsiteServiceProvider::class, 'forceHttpsInProduction');
    $provider = new WebsiteServiceProvider(app());

    $force->invoke($provider);
    expect(url('/members'))->toStartWith('http://');

    app()->detectEnvironment(fn () => 'production');
    $force->invoke($provider);
    expect(url('/members'))->toStartWith('https://');

    URL::forceScheme(null);
});
