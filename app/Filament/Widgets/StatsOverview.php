<?php

namespace App\Filament\Widgets;

use App\Enums\PropertyStatus;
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
        $byStatus = Property::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $count = fn (PropertyStatus ...$statuses) => collect($statuses)->sum(fn ($s) => $byStatus[$s->value] ?? 0);

        return [
            Stat::make('Listing tersedia', $count(PropertyStatus::Available))->color('primary'),
            Stat::make('Booking', $count(PropertyStatus::Reserved))->color('warning'),
            Stat::make('Terjual/Tersewa', $count(PropertyStatus::Sold, PropertyStatus::Rented)),
            Stat::make('Total dilihat', Number::format((int) Property::sum('views_count'), locale: 'id')),
            Stat::make('Total klik WhatsApp', Number::format((int) Property::sum('whatsapp_clicks'), locale: 'id')),
        ];
    }
}
