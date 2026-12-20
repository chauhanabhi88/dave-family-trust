<?php

it('serves a 180x56 PNG that is never cached', function () {
    $response = $this->get('/captcha/contact.png');

    $response->assertOk()->assertHeader('Content-Type', 'image/png');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');

    $body = $response->getContent();
    expect(substr($body, 0, 8))->toBe("\x89PNG\r\n\x1a\n");

    $size = getimagesizefromstring($body);
    expect([$size[0], $size[1]])->toBe([180, 56]);
});

it('issues a new challenge on every request', function () {
    $hashes = [];
    foreach (range(1, 8) as $i) {
        $this->get('/captcha/contact.png');
        $hashes[] = session('captcha_challenge.contact.hash');
    }

    expect($hashes)->each->not->toBeNull()
        ->and(array_unique($hashes))->not->toHaveCount(1);
});

it('keeps a separate challenge per form', function () {
    $this->get('/captcha/contact.png');
    $this->get('/captcha/register.png');

    expect(session('captcha_challenge.contact'))->not->toBeNull()
        ->and(session('captcha_challenge.register'))->not->toBeNull();
});

it('does not serve a captcha for form names with unexpected characters', function () {
    $response = $this->get('/captcha/Bad-Name.png');

    expect((string) $response->headers->get('Content-Type'))->not->toContain('image/png')
        ->and(session('captcha_challenge'))->toBeNull();
});

it('rate limits to 30 images a minute', function () {
    foreach (range(1, 30) as $i) {
        $this->get('/captcha/contact.png')->assertOk();
    }

    $this->get('/captcha/contact.png')->assertStatus(429);
});
