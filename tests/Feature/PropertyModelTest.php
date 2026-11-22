<?php

use App\Enums\PropertyStatus;
use App\Models\Property;

it('generates sequential listing codes', function () {
    $first = Property::factory()->create();
    $second = Property::factory()->create();

    expect($first->code)->toBe('PA-0001')->and($second->code)->toBe('PA-0002');
});

it('makes slugs unique and keeps them when the title changes', function () {
    $a = Property::factory()->create(['title' => 'Villa Ubud']);
    $b = Property::factory()->create(['title' => 'Villa Ubud']);

    $a->update(['title' => 'Villa Ubud Baru']);

    expect($a->fresh()->slug)->toBe('villa-ubud')->and($b->slug)->toBe('villa-ubud-2');
});

it('sets published_at the first time a listing leaves draft', function () {
    $property = Property::factory()->draft()->create();
    expect($property->published_at)->toBeNull();

    $property->update(['status' => PropertyStatus::Available]);
    expect($property->published_at)->not->toBeNull();
});
