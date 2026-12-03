<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Properties\PropertyResource;
use App\Models\Property;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Number;

class TopPropertiesTable extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Properti paling banyak dilihat')
            ->query(Property::query()->orderByDesc('views_count')->limit(5))
            ->paginated(false)
            ->recordUrl(fn (Property $record) => PropertyResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('title')->label('Judul')->description(fn (Property $record) => $record->code),
                TextColumn::make('views_count')->label('Dilihat')->numeric(),
                TextColumn::make('whatsapp_clicks')->label('Klik WA')->numeric(),
                TextColumn::make('click_rate')
                    ->label('Rasio klik')
                    ->state(fn (Property $record) => $record->views_count
                        ? Number::format($record->whatsapp_clicks / $record->views_count * 100, maxPrecision: 1, locale: 'id').'%'
                        : '–'),
            ]);
    }
}
