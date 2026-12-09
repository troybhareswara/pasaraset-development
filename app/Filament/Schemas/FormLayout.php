<?php

namespace App\Filament\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Illuminate\Support\HtmlString;

/**
 * Kerangka form listing (redesign Figma 04/06), dipakai form Properti dan Aset:
 * kolom kiri berisi section bernomor, kolom kanan menempel (sticky) berisi kartu "Publikasi"
 * (status, unggulan, tombol simpan) dan panel gelap "Bagian formulir" yang mencentang section yang sudah terisi.
 */
class FormLayout
{
    /**
     * @param  array<Component>  $main  section form
     * @param  array<Component>  $publication  field di kartu Publikasi (status, unggulan, ...)
     * @param  array<int, array{id: string, label: string|\Closure, fields: array<string>, mode?: string, counted?: bool, visible?: \Closure}>  $progress
     */
    public static function make(array $main, array $publication, array $progress): Flex
    {
        return Flex::make([
            Group::make($main)
                ->extraAttributes(['class' => 'pa-form-main']),
            Group::make([
                Section::make('Publikasi')
                    ->schema([
                        ...$publication,
                        // Tombol simpan dari halaman Create/Edit (App\Filament\Concerns\HasPublicationPanel).
                        Actions::make(fn ($livewire) => method_exists($livewire, 'getPublicationActions') ? $livewire->getPublicationActions() : [])
                            ->fullWidth()
                            ->extraAttributes(['class' => 'pa-publication-actions']),
                    ])
                    ->extraAttributes(['class' => 'pa-publication']),
                View::make('filament.admin.forms.progress')
                    ->viewData(fn ($get) => [
                        'sections' => collect($progress)
                            ->filter(fn (array $section) => ! isset($section['visible']) || ($section['visible'])($get))
                            ->map(fn (array $section) => [
                                'id' => $section['id'],
                                'label' => $section['label'] instanceof \Closure ? ($section['label'])($get) : $section['label'],
                                'fields' => $section['fields'],
                                'mode' => $section['mode'] ?? 'every',
                                'counted' => $section['counted'] ?? true,
                            ])
                            ->values()
                            ->all(),
                    ]),
            ])
                ->grow(false)
                ->extraAttributes(['class' => 'pa-form-aside']),
        ])
            ->from('lg')
            ->extraAttributes(['class' => 'pa-form-layout']);
    }

    /** Judul section bernomor: bulatan angka + teks. */
    public static function heading(int|string $step, string $title): HtmlString
    {
        return new HtmlString('<span class="pa-step">'.e($step).'</span><span class="pa-step-title">'.e($title).'</span>');
    }

    /** Teks kecil di kanan kepala section ("Wajib", "7 dipilih", ...). */
    public static function note(string|\Closure $text, bool $required = false): Text
    {
        return Text::make($text)->extraAttributes(['class' => $required ? 'pa-section-note pa-section-note-required' : 'pa-section-note']);
    }

    /** Tombol −/+ di dalam input angka (tanpa request ke server: memicu event input bawaan). */
    public static function stepper(): HtmlString
    {
        $button = fn (string $dir, string $label, string $path) => '<button type="button" class="pa-stepper-btn" aria-label="'.$label.'" '
            .'x-on:click="const i = $el.closest(\'.fi-input-wrp\').querySelector(\'input\'); i.'.$dir.'(); i.dispatchEvent(new Event(\'input\', { bubbles: true }))">'
            .'<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="'.$path.'"/></svg></button>';

        return new HtmlString('<span class="pa-stepper">'
            .$button('stepDown', 'Kurangi', 'M3.5 8h9')
            .$button('stepUp', 'Tambah', 'M3.5 8h9M8 3.5v9')
            .'</span>');
    }

    /** Status di kartu Publikasi. */
    public static function status(array $options, string $default): Select
    {
        return Select::make('status')
            ->options($options)
            ->default($default)
            ->required()
            ->native(false)
            ->helperText('Draf tidak tampil di website.');
    }

    public static function featured(string $helper): Toggle
    {
        return Toggle::make('is_featured')
            ->label('Unggulan')
            ->helperText($helper);
    }
}
