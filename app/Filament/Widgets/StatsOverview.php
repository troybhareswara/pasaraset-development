<?php

namespace App\Filament\Widgets;

use App\Enums\PropertyStatus;
use App\Models\Asset;
use App\Models\Property;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getColumns(): int
    {
        return 5;
    }

    protected function getStats(): array
    {
        // Gabungan properti + aset (mobil, motor, lainnya).
        $byStatus = collect([Property::class, Asset::class])
            ->flatMap(fn (string $model) => $model::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->get())
            ->groupBy('status')->map(fn ($rows) => $rows->sum('total'));
        $count = fn (PropertyStatus ...$statuses) => collect($statuses)->sum(fn ($s) => $byStatus[$s->value] ?? 0);
        $sum = fn (string $column) => (int) Property::sum($column) + (int) Asset::sum($column);

        return [
            Stat::make('Listing tersedia', $count(PropertyStatus::Available))->color('success')
                ->description(Property::where('status', PropertyStatus::Available)->count().' properti · '.Asset::where('status', PropertyStatus::Available)->count().' aset lain'),
            Stat::make('Booking', $count(PropertyStatus::Reserved))->color('warning'),
            Stat::make('Terjual/Tersewa', $count(PropertyStatus::Sold, PropertyStatus::Rented)),
            Stat::make('Total dilihat', Number::format($sum('views_count'), locale: 'id')),
            Stat::make('Total klik WhatsApp', Number::format($sum('whatsapp_clicks'), locale: 'id')),
        ];
    }
}
