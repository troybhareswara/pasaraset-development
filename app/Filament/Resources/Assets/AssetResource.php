<?php

namespace App\Filament\Resources\Assets;

use App\Enums\AssetCategory;
use App\Filament\Resources\Assets\Pages\CreateAsset;
use App\Filament\Resources\Assets\Pages\EditAsset;
use App\Filament\Resources\Assets\Pages\ListAssets;
use App\Filament\Resources\Assets\Schemas\AssetForm;
use App\Filament\Resources\Assets\Tables\AssetsTable;
use App\Models\Asset;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Satu resource untuk mobil, motor, dan aset lainnya. Di sidebar tampil sebagai tiga menu
 * (masing-masing membuka tab kategorinya), agar terasa terpisah bagi owner tanpa tiga salinan kode.
 */
class AssetResource extends Resource
{
    protected static ?string $model = Asset::class;

    protected static ?string $modelLabel = 'aset';

    protected static ?string $pluralModelLabel = 'aset';

    protected static ?string $slug = 'aset';

    protected static string|\UnitEnum|null $navigationGroup = 'Listing';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return AssetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssetsTable::configure($table);
    }

    /** Menu Mobil · Motor · Aset Lainnya, masing-masing ke tab kategorinya. */
    public static function getNavigationItems(): array
    {
        return collect(AssetCategory::cases())->map(fn (AssetCategory $category, int $i) => NavigationItem::make($category->getLabel())
            ->group(static::getNavigationGroup())
            ->icon($category->getIcon())
            ->sort(2 + $i)
            ->badge(fn () => (string) Asset::where('category', $category)->count())
            ->url(static::getUrl('index', ['tab' => $category->value]))
            ->isActiveWhen(fn () => request()->routeIs(static::getRouteBaseName().'.*') && static::activeCategory() === $category)
        )->all();
    }

    /** Kategori yang sedang dibuka: dari tab daftar, ?kategori= di halaman buat, atau record yang diedit. */
    public static function activeCategory(): ?AssetCategory
    {
        $record = request()->route('record');

        return AssetCategory::tryFrom((string) (request('tab') ?? request('kategori')))
            ?? ($record ? Asset::withTrashed()->find($record)?->category : null)
            ?? (request()->routeIs(static::getRouteBaseName().'.index') ? AssetCategory::Car : null);
    }

    /** @return list<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'code', 'brand', 'model', 'subcategory'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssets::route('/'),
            'create' => CreateAsset::route('/create'),
            'edit' => EditAsset::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
