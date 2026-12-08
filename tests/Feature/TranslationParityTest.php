<?php

use Illuminate\Support\Arr;

/** Kunci terjemahan Indonesia dan English harus sama persis (PROMPT-REVISI-CLIENT Fase 2). */
function langKeys(string $locale, string $file): array
{
    return array_keys(Arr::dot(require lang_path("{$locale}/{$file}.php")));
}

it('keeps lang/id and lang/en keys identical', function (string $file) {
    $id = langKeys('id', $file);
    $en = langKeys('en', $file);

    expect(array_values(array_diff($id, $en)))->toBe([], "Kunci ada di id tetapi tidak di en ({$file})")
        ->and(array_values(array_diff($en, $id)))->toBe([], "Kunci ada di en tetapi tidak di id ({$file})");
})->with(['site', 'enums']);

it('has a label for every enum case in both languages', function () {
    foreach (glob(app_path('Enums/*.php')) as $path) {
        $class = 'App\\Enums\\'.basename($path, '.php');
        if (! enum_exists($class) || ! method_exists($class, 'getLabel')) {
            continue;
        }
        foreach (['id', 'en'] as $locale) {
            app()->setLocale($locale);
            foreach ($class::cases() as $case) {
                expect($case->getLabel())->not->toStartWith('enums.', "{$class}::{$case->name} belum diterjemahkan ({$locale})");
            }
        }
    }
    app()->setLocale('id');
});
