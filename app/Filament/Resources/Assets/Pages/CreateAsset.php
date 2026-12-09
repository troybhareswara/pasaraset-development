<?php

namespace App\Filament\Resources\Assets\Pages;

use App\Enums\AssetCategory;
use App\Filament\Concerns\HasPublicationPanel;
use App\Filament\Resources\Assets\AssetResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateAsset extends CreateRecord
{
    use HasPublicationPanel;

    protected static string $resource = AssetResource::class;

    public function getTitle(): string|Htmlable
    {
        $category = AssetCategory::tryFrom((string) request('kategori'));

        return $category ? 'Buat '.strtolower($category->getLabel()) : 'Buat aset';
    }

    /** Kembali ke tab kategori listing yang baru dibuat. */
    protected function getRedirectUrl(): string
    {
        return AssetResource::getUrl('index', ['tab' => $this->record->category->value]);
    }

    /** "Listing / Mobil / Buat": kategori menggantikan label resource "Aset". */
    public function getBreadcrumbs(): array
    {
        $category = AssetCategory::tryFrom((string) ($this->data['category'] ?? request('kategori')));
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
