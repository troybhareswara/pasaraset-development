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
use Filament\Tables\Filters\Filter;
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
            ->searchPlaceholder('Cari judul, kode, kawasan')
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filter lain')->color('gray'))
            ->columnManagerTriggerAction(fn (Action $action) => $action->iconButton()->color('gray')->tooltip('Atur kolom'))
            ->columns([
                // Redesign Figma 03: foto + judul + kode · lokasi dalam satu kolom "Listing" (foto memakai label kolom).
                SpatieMediaLibraryImageColumn::make('gallery')
                    ->label('Listing')
                    ->collection('gallery')
                    ->conversion('thumb')
                    ->limit(1)
                    ->imageWidth(64)
                    ->imageHeight(48),
                TextColumn::make('title')
                    ->label('')
                    ->searchable(['title', 'area', 'code'])
                    ->description(fn (Property $record) => $record->code.' · '.$record->location())
                    ->limit(60)
                    ->wrap()
                    ->lineClamp(1)
                    ->extraHeaderAttributes(['style' => 'min-width: 14rem']),
                TextColumn::make('property_type')
                    ->label('Jenis')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn (Property $record) => $record->formattedPrice())
                    ->description(fn (Property $record) => $record->listing_type->getLabel())
                    ->sortable(),
                TextColumn::make('code')
                    ->label('Kode')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('regency')
                    ->label('Kabupaten')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('english')
                    ->label('EN')
                    ->tooltip('Versi English')
                    ->state(fn ($record) => $record->hasEnglish() ? 'Ada' : 'Belum')
                    ->color(fn (string $state) => $state === 'Ada' ? 'success' : 'gray'),
                ToggleColumn::make('is_featured')
                    ->label('Unggulan'),
                TextColumn::make('views_count')
                    ->label('Dilihat')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('whatsapp_clicks')
                    ->label('Klik WA')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('listing_type')->label('Tipe')->options(ListingType::class),
                SelectFilter::make('property_type')->label('Jenis')->options(PropertyType::class),
                SelectFilter::make('status')->options(PropertyStatus::class),
                SelectFilter::make('regency')->label('Kabupaten')->options(BaliRegency::class),
                TernaryFilter::make('is_featured')->label('Unggulan')->placeholder('Semua'),
                Filter::make('no_english')
                    ->label('Belum ada versi English')
                    ->query(fn ($query) => $query->where(fn ($q) => $q->whereNull('title_en')->orWhere('title_en', '')->orWhereNull('description_en')->orWhere('description_en', ''))),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Ubah'),
                // Aksi sekunder di menu ⋯ agar kolom aksi tidak memaksa tabel menggulir ke samping.
                ActionGroup::make([
                    Action::make('viewOnSite')
                        ->label('Lihat di website')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Property $record) => route('properties.show', $record))
                        ->openUrlInNewTab()
                        ->visible(fn (Property $record) => ! $record->trashed() && $record->status !== PropertyStatus::Draft),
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
