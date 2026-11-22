<?php

use App\Support\WhatsApp;

it('normalizes Indonesian phone numbers to 62 format', function (?string $input, string $expected) {
    expect(WhatsApp::normalize($input))->toBe($expected);
})->with([
    ['081234567890', '6281234567890'],
    ['+62 812-3456-7890', '6281234567890'],
    ['6281234567890', '6281234567890'],
    ['81234567890', '6281234567890'],
    ['', ''],
    [null, ''],
]);
