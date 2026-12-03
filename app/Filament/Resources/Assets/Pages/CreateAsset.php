<?php

namespace App\Filament\Resources\Assets\Pages;

use App\Enums\AssetCategory;
use App\Filament\Resources\Assets\AssetResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateAsset extends CreateRecord
{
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
}
