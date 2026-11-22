<?php

namespace App\Filament\Resources\Properties\Tables;

use App\Enums\BaliRegency;
use App\Enums\ListingType;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Filament\Resources\Properties\PropertyResource;
use App\Models\Property;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class PropertiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('gallery')
                    ->label('Foto')
                    ->collection('gallery')
                    ->conversion('thumb')
                    ->limit(1)
                    ->imageSize(56),
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable(['title', 'area'])
                    ->description(fn (Property $record) => $record->area)
                    ->limit(45)
                    ->wrap(),
                TextColumn::make('listing_type')
                    ->label('Tipe')
                    ->badge(),
                TextColumn::make('property_type')
                    ->label('Jenis')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn (Property $record) => $record->formattedPrice())
                    ->sortable(),
                TextColumn::make('regency')
                    ->label('Kabupaten')
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge(),
                ToggleColumn::make('is_featured')
                    ->label('Unggulan'),
                TextColumn::make('views_count')
                    ->label('Dilihat')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('whatsapp_clicks')
                    ->label('Klik WA')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('listing_type')->label('Tipe')->options(ListingType::class),
                SelectFilter::make('property_type')->label('Jenis')->options(PropertyType::class),
                SelectFilter::make('status')->options(PropertyStatus::class),
                SelectFilter::make('regency')->label('Kabupaten')->options(BaliRegency::class),
                TernaryFilter::make('is_featured')->label('Unggulan'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('viewOnSite')
                    ->label('Lihat di website')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Property $record) => route('properties.show', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Property $record) => ! $record->trashed() && $record->status !== PropertyStatus::Draft),
                EditAction::make(),
                ActionGroup::make([
                    ReplicateAction::make()
                        ->label('Duplikat')
                        ->modalDescription('Salinan dibuat sebagai draf, tanpa foto.')
                        ->excludeAttributes(['code', 'slug', 'views_count', 'whatsapp_clicks', 'published_at', 'is_featured'])
                        ->beforeReplicaSaved(function (Property $replica) {
                            $replica->title = str($replica->title)->limit(140, '')->append(' (salinan)')->toString();
                            $replica->status = PropertyStatus::Draft;
                        })
                        ->successRedirectUrl(fn (Property $replica) => PropertyResource::getUrl('edit', ['record' => $replica])),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('changeStatus')
                        ->label('Ubah status')
                        ->icon(Heroicon::OutlinedTag)
                        ->schema([
                            Select::make('status')
                                ->options(PropertyStatus::class)
                                ->required()
                                ->native(false),
                        ])
                        // Simpan satu per satu agar model event (published_at) tetap berjalan.
                        ->action(fn (Collection $records, array $data) => $records->each->update(['status' => $data['status']]))
                        ->deselectRecordsAfterCompletion()
                        ->successNotificationTitle('Status diperbarui'),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
