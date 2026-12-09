<?php

namespace App\Filament\Resources\Assets\Pages;

use App\Enums\PropertyStatus;
use App\Filament\Concerns\HasPublicationPanel;
use App\Filament\Resources\Assets\AssetResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditAsset extends EditRecord
{
    use HasPublicationPanel;

    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewOnSite')
                ->label('Lihat di website')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn () => $this->record->url())
                ->openUrlInNewTab()
                ->visible(fn () => ! $this->record->trashed() && $this->record->status !== PropertyStatus::Draft),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /** "Listing / Mobil / Buat": kategori menggantikan label resource "Aset". */
    public function getBreadcrumbs(): array
    {
        $category = $this->record->category;
        $crumbs = parent::getBreadcrumbs();

        if (! $category) {
            return ['Listing', ...$crumbs];
        }

        return [
            'Listing',
            AssetResource::getUrl('index', ['tab' => $category->value]) => $category->getLabel(),
            ...array_slice($crumbs, 1, preserve_keys: false),
        ];
    }
}
