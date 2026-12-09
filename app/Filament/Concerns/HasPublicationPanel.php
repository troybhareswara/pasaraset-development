<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Halaman Create/Edit listing (redesign Figma 04/06): tombol simpan pindah dari bawah form ke kartu "Publikasi"
 * di kolom kanan (lihat App\Filament\Schemas\FormLayout). Tombol tetap aksi bawaan Filament (submit, buat lainnya, batal).
 */
trait HasPublicationPanel
{
    /** @return array<Action> */
    public function getPublicationActions(): array
    {
        return collect($this->getFormActions())
            ->map(fn (Action $action) => $action->getName() === 'cancel' ? $action->link() : $action)
            ->all();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this instanceof CreateRecord
            ? 'Isi bagian bertanda * dulu. Listing berstatus Draf tidak tampil di website.'
            : parent::getSubheading();
    }

    /** "Listing / Properti / Buat" */
    public function getBreadcrumbs(): array
    {
        return ['Listing', ...parent::getBreadcrumbs()];
    }

    /** Form tanpa baris tombol di bawah: tombolnya dirender di kartu Publikasi. */
    public function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler($this->getSubmitFormLivewireMethodName());
    }
}
