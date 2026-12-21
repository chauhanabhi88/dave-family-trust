<?php

/**
 * A field whose id repeats the page's own `content` landmark breaks its label and the skip link.
 */
it('gives every element on the form pages its own id', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    preg_match_all('/\sid="([^"]+)"/', $html, $found);
    $repeated = array_keys(array_filter(array_count_values($found[1]), fn (int $times) => $times > 1));

    expect($found[1])->toContain('content')->and($repeated)->toBe([]);
})->with(['/', '/contact-us']);
