<?php

namespace App\Filament\Resources\Assets\Pages;

use App\Enums\AssetCategory;
use App\Filament\Resources\Assets\AssetResource;
use App\Models\Asset;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class ListAssets extends ListRecords
{
    protected static string $resource = AssetResource::class;

    /** Tab per kategori (?tab=car|motorcycle|other) — tujuan menu sidebar Mobil/Motor/Aset Lainnya. */
    public function getTabs(): array
    {
        return collect(AssetCategory::cases())->mapWithKeys(fn (AssetCategory $category) => [
            $category->value => Tab::make($category->getLabel())
                ->icon($category->getIcon())
                ->badge(Asset::where('category', $category)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('category', $category)),
        ])->all();
    }

    public function getTitle(): string|Htmlable
    {
        return AssetCategory::tryFrom((string) $this->activeTab)?->getLabel() ?? 'Aset';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(fn () => 'Buat '.strtolower(AssetCategory::tryFrom((string) $this->activeTab)?->getLabel() ?? 'aset'))
                // Kategori form ikut tab yang sedang dibuka.
                ->url(fn () => AssetResource::getUrl('create', ['kategori' => $this->activeTab ?: AssetCategory::Car->value])),
        ];
    }
}
