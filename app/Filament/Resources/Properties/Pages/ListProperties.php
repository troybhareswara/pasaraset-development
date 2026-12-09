<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Enums\ListingType;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Filament\Concerns\HasQuickFilters;
use App\Filament\Resources\Properties\PropertyResource;
use App\Models\Property;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListProperties extends ListRecords
{
    use HasQuickFilters;

    protected static string $resource = PropertyResource::class;

    /** @return array<int|string, string> */
    public function getBreadcrumbs(): array
    {
        return ['Listing', 'Properti'];
    }

    /** "8 listing · 5 tersedia · 1 booking · 2 terjual/tersewa" */
    public function getSubheading(): ?string
    {
        $counts = Property::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $count = fn (PropertyStatus ...$statuses) => collect($statuses)->sum(fn (PropertyStatus $s) => (int) ($counts[$s->value] ?? 0));

        return collect([
            $counts->sum().' listing',
            $count(PropertyStatus::Available).' tersedia',
            $count(PropertyStatus::Reserved).' booking',
            $count(PropertyStatus::Sold, PropertyStatus::Rented).' terjual/tersewa',
        ])->implode(' · ');
    }

    public function getQuickFilters(): array
    {
        $options = fn (array $cases) => collect($cases)->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])->all();

        return [
            'listing_type' => ['label' => 'Tipe', 'options' => $options(ListingType::cases())],
            'property_type' => ['label' => 'Jenis', 'options' => $options(PropertyType::cases())],
            'status' => ['label' => 'Status', 'options' => $options(PropertyStatus::cases())],
        ];
    }

    /** Tab status: hanya tampil di HP (desain 09); di desktop status dipilih lewat filter cepat. */
    public function getTabs(): array
    {
        $closed = [PropertyStatus::Sold, PropertyStatus::Rented];

        return [
            'semua' => Tab::make('Semua')->badge(Property::count()),
            'tersedia' => Tab::make('Tersedia')
                ->badge(Property::where('status', PropertyStatus::Available)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PropertyStatus::Available)),
            'booking' => Tab::make('Booking')
                ->badge(Property::where('status', PropertyStatus::Reserved)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PropertyStatus::Reserved)),
            'terjual' => Tab::make('Terjual / tersewa')
                ->badge(Property::whereIn('status', $closed)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', $closed)),
        ];
    }

    /** @return array<string> */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'pa-mobile-tabs'];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->icon(Heroicon::Plus),
        ];
    }
}
