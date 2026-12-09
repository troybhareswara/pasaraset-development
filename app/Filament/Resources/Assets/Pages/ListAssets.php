<?php

namespace App\Filament\Resources\Assets\Pages;

use App\Enums\AssetCategory;
use App\Enums\AssetCondition;
use App\Enums\PropertyStatus;
use App\Filament\Concerns\HasQuickFilters;
use App\Filament\Resources\Assets\AssetResource;
use App\Filament\Resources\Assets\Tables\AssetsTable;
use App\Models\Asset;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class ListAssets extends ListRecords
{
    use HasQuickFilters;

    protected static string $resource = AssetResource::class;

    /** Tab per kategori (?tab=car|motorcycle|other): tujuan menu sidebar Mobil/Motor/Aset Lainnya. */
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
        return $this->category()->getLabel();
    }

    /** @return array<int|string, string> */
    public function getBreadcrumbs(): array
    {
        return ['Listing', $this->category()->getLabel()];
    }

    /** "3 listing · 3 tersedia" (+ booking / terjual bila ada) untuk kategori di tab aktif. */
    public function getSubheading(): ?string
    {
        $counts = Asset::query()->where('category', $this->category())->toBase()
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $count = fn (PropertyStatus $status) => (int) ($counts[$status->value] ?? 0);

        return collect([
            $counts->sum().' listing',
            $count(PropertyStatus::Available).' tersedia',
            $count(PropertyStatus::Reserved) ? $count(PropertyStatus::Reserved).' booking' : null,
            $count(PropertyStatus::Sold) ? $count(PropertyStatus::Sold).' terjual' : null,
        ])->filter()->implode(' · ');
    }

    public function getQuickFilters(): array
    {
        $category = $this->category();
        $statuses = collect(PropertyStatus::saleOptions())->mapWithKeys(fn (PropertyStatus $s) => [$s->value => $s->getLabel()])->all();
        $conditions = collect(AssetCondition::forCategory($category))->mapWithKeys(fn (AssetCondition $c) => [$c->value => $c->getLabel()])->all();

        return [
            ...($category->isVehicle()
                ? ['brand' => ['label' => 'Merek', 'options' => AssetsTable::distinct($this, 'brand')]]
                : ['subcategory' => ['label' => 'Jenis', 'options' => AssetsTable::distinct($this, 'subcategory')]]),
            'condition' => ['label' => 'Kondisi', 'options' => $conditions],
            'status' => ['label' => 'Status', 'options' => $statuses],
        ];
    }

    /** Pindah kategori: buang filter yang khusus kategori sebelumnya (merek, jenis, kondisi). */
    public function updatedActiveTab(): void
    {
        parent::updatedActiveTab();

        foreach (['brand', 'subcategory', 'condition'] as $filter) {
            $this->removeTableFilter($filter);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon(Heroicon::Plus)
                ->label(fn () => 'Buat '.strtolower($this->category()->getLabel()))
                // Kategori form ikut tab yang sedang dibuka.
                ->url(fn () => AssetResource::getUrl('create', ['kategori' => $this->category()->value])),
        ];
    }

    private function category(): AssetCategory
    {
        return AssetCategory::tryFrom((string) $this->activeTab) ?? AssetCategory::Car;
    }
}
