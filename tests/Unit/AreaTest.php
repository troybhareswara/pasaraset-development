<?php

use App\Support\Area;

it('formats area in m² and are', function (float $m2, string $expected) {
    expect(Area::format($m2))->toBe($expected);
})->with([
    [500, '500 m² (5 are)'],
    [1500, '1.500 m² (15 are)'],
    [250, '250 m² (2,5 are)'],
    [45.5, '45,5 m² (0,46 are)'],
]);

it('formats area with English separators', function (float $m2, string $expected) {
    expect(Area::format($m2, 'en'))->toBe($expected);
})->with([
    [500, '500 m² (5 are)'],
    [1500, '1,500 m² (15 are)'],
    [250, '250 m² (2.5 are)'],
    [45.5, '45.5 m² (0.46 are)'],
]);
