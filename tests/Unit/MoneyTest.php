<?php

use App\Support\Money;

it('formats short prices in miliar and juta', function (int $amount, string $expected) {
    expect(Money::short($amount))->toBe($expected);
})->with([
    [1_600_000_000, 'Rp 1,6 M'],
    [2_000_000_000, 'Rp 2 M'],
    [2_150_000_000, 'Rp 2,15 M'],
    [12_500_000_000, 'Rp 12,5 M'],
    [1_250_000_000_000, 'Rp 1.250 M'],
    [350_000_000, 'Rp 350 jt'],
    [45_000_000, 'Rp 45 jt'],
    [1_500_000, 'Rp 1,5 jt'],
    [999_999_999, 'Rp 1 M'],      // pembulatan tidak boleh menghasilkan "1.000 jt"
    [750_000, 'Rp 750.000'],
    [0, 'Rp 0'],
]);

it('formats full prices with thousand separators', function () {
    expect(Money::full(1_600_000_000))->toBe('Rp 1.600.000.000');
});

it('formats short prices in billions and millions for English', function (int $amount, string $expected) {
    expect(Money::short($amount, 'en'))->toBe($expected);
})->with([
    [1_600_000_000, 'Rp 1.6B'],
    [2_000_000_000, 'Rp 2B'],
    [2_150_000_000, 'Rp 2.15B'],
    [1_250_000_000_000, 'Rp 1,250B'],
    [350_000_000, 'Rp 350M'],
    [1_500_000, 'Rp 1.5M'],
    [999_999_999, 'Rp 1B'],
    [750_000, 'Rp 750,000'],
]);

it('formats full prices with English separators', function () {
    expect(Money::full(1_600_000_000, 'en'))->toBe('Rp 1,600,000,000');
});
