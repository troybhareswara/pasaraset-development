<?php

namespace App\Filament\Pages;

use App\Enums\AssetCategory;
use App\Filament\Resources\Assets\AssetResource;
use App\Filament\Resources\Properties\PropertyResource;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

/** Dasbor (redesign Figma): judul + subjudul, tombol Buat aset (pilih kategori) & Buat properti. */
class Dashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::OutlinedSquares2x2;

    public function getSubheading(): ?string
    {
        return 'Ringkasan listing dan minat pembeli di website.';
    }

    public function getColumns(): int|array
    {
        return 1;
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make(collect(AssetCategory::cases())->map(fn (AssetCategory $category) => Action::make('create_'.$category->value)
                ->label($category->getLabel())
                ->icon($category->getIcon())
                ->url(AssetResource::getUrl('create', ['kategori' => $category->value])))->all())
                ->label('Buat aset')
                ->icon(Heroicon::Plus)
                ->button()
                ->color('gray')
                ->extraAttributes(['class' => 'pa-btn-outline']),
            Action::make('createProperty')
                ->label('Buat properti')
                ->icon(Heroicon::Plus)
                ->url(PropertyResource::getUrl('create')),
        ];
    }
}
