<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Assets\AssetResource;
use App\Models\Asset;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Number;

class TopAssetsTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Mobil, motor & aset lain paling banyak dilihat')
            ->query(Asset::query()->orderByDesc('views_count')->limit(5))
            ->paginated(false)
            ->recordUrl(fn (Asset $record) => AssetResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('title')->label('Judul')->description(fn (Asset $record) => $record->code),
                TextColumn::make('views_count')->label('Dilihat')->numeric(),
                TextColumn::make('whatsapp_clicks')->label('Klik WA')->numeric(),
                TextColumn::make('click_rate')
                    ->label('Rasio klik')
                    ->state(fn (Asset $record) => $record->views_count
                        ? Number::format($record->whatsapp_clicks / $record->views_count * 100, maxPrecision: 1, locale: 'id').'%'
                        : '–'),
            ]);
    }
}
