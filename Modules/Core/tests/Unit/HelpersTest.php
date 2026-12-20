<?php

it('formats amounts with Indian digit grouping', function (float $amount, string $expected) {
    expect(format_inr($amount))->toBe($expected);
})->with([
    [1234567.5, '₹12,34,567.50'],
    [500, '₹500.00'],
    [1000, '₹1,000.00'],
    [100000, '₹1,00,000.00'],
    [0, '₹0.00'],
]);

it('can leave the rupee symbol out', function () {
    expect(format_inr(123456, false))->toBe('1,23,456.00');
});

it('spells amounts in words using lakh and crore', function (float $amount, string $expected) {
    expect(amount_in_words_inr($amount))->toBe($expected);
})->with([
    [500, 'Rupees Five Hundred Only'],
    [100000.25, 'Rupees One Lakh and Twenty Five Paise Only'],
    [123456, 'Rupees One Lakh Twenty Three Thousand Four Hundred Fifty Six Only'],
    [10000000, 'Rupees One Crore Only'],
    [0, 'Rupees Zero Only'],
    [21.5, 'Rupees Twenty One and Fifty Paise Only'],
]);

it('formats file sizes', function (int $bytes, string $expected) {
    expect(human_filesize($bytes))->toBe($expected);
})->with([
    [245760, '240 KB'],
    [512, '512 B'],
    [1536, '1.5 KB'],
    [5 * 1024 * 1024, '5 MB'],
]);
