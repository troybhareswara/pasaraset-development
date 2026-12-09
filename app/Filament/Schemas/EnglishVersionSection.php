<?php

namespace App\Filament\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;

/** Bagian "Versi English (opsional)" yang dipakai form Properti dan Aset (Catatan Implementasi #23). */
class EnglishVersionSection
{
    public static function make(): Section
    {
        return Section::make(FormLayout::heading('EN', 'Versi English'))
            ->id('pa-sec-english')
            ->description('Opsional · kosong = halaman /en tampil dalam bahasa Indonesia')
            ->collapsible()
            ->collapsed()
            ->schema([
                TextInput::make('title_en')->label('Judul (EN)')->maxLength(150),
                RichEditor::make('description_en')
                    ->label('Deskripsi (EN)')
                    ->toolbarButtons([
                        ['bold', 'italic', 'link'],
                        ['h2', 'h3'],
                        ['bulletList', 'orderedList'],
                        ['undo', 'redo'],
                    ]),
                TextInput::make('meta_title_en')
                    ->label('Meta title (EN)')
                    ->maxLength(70)
                    ->live(debounce: 500)
                    ->hint(fn (?string $state) => Str::length($state ?? '').'/70 karakter'),
                Textarea::make('meta_description_en')
                    ->label('Meta description (EN)')
                    ->maxLength(160)
                    ->rows(3)
                    ->live(debounce: 500)
                    ->hint(fn (?string $state) => Str::length($state ?? '').'/160 karakter'),
            ]);
    }
}
