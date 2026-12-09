<?php

namespace App\Filament\Resources\Assets\Tables;

use App\Enums\AssetCategory;
use App\Enums\AssetCondition;
use App\Enums\BaliRegency;
use App\Enums\PropertyStatus;
use App\Filament\Resources\Assets\AssetResource;
use App\Models\Asset;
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

/** Tabel aset (mobil/motor/lainnya: kategori dipilih lewat tab di halaman daftar). Mengikuti pola PropertiesTable. */
class AssetsTable
{
    public static function configure(Table $table): Table
    {
        $saleStatuses = collect(PropertyStatus::saleOptions())->mapWithKeys(fn (PropertyStatus $s) => [$s->value => $s->getLabel()])->all();

        return $table
            ->defaultSort('updated_at', 'desc')
            ->searchPlaceholder('Cari judul, kode, merek')
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filter lain')->color('gray'))
            ->columnManagerTriggerAction(fn (Action $action) => $action->iconButton()->color('gray')->tooltip('Atur kolom'))
            ->columns([
                // Redesign Figma 05: foto + judul + kode · lokasi dalam satu kolom "Listing".
                SpatieMediaLibraryImageColumn::make('gallery')
                    ->label('Listing')
                    ->collection('gallery')
                    ->conversion('thumb')
                    ->limit(1)
                    ->imageWidth(64)
                    ->imageHeight(48),
                TextColumn::make('title')
                    ->label('')
                    ->searchable(['title', 'code', 'brand', 'model', 'subcategory', 'area'])
                    ->description(fn (Asset $record) => $record->code.' · '.$record->location())
                    ->limit(60)
                    ->wrap()
                    ->lineClamp(1)
                    ->extraHeaderAttributes(['style' => 'min-width: 14rem']),
                // Tipe bodi (mobil) / jenis motor / jenis aset (lainnya), mengikuti tab yang dibuka.
                TextColumn::make('kind')
                    ->label(fn ($livewire) => match (AssetCategory::tryFrom((string) ($livewire->activeTab ?? ''))) {
                        AssetCategory::Motorcycle => 'Jenis motor',
                        AssetCategory::Other => 'Jenis',
                        default => 'Tipe bodi',
                    })
                    ->state(fn (Asset $record) => match ($record->category) {
                        AssetCategory::Car => $record->car_body?->getLabel(),
                        AssetCategory::Motorcycle => $record->motorcycle_type?->getLabel(),
                        default => $record->subcategory,
                    })
                    ->badge()
                    ->color('gray'),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn (Asset $record) => $record->formattedPrice())
                    ->description(fn (Asset $record) => $record->condition?->getLabel())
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
                SelectFilter::make('status')->options($saleStatuses),
                // Merek & jenis: pilihan diambil dari data kategori yang sedang dibuka.
                SelectFilter::make('brand')
                    ->label('Merek')
                    ->options(fn ($livewire) => self::distinct($livewire, 'brand')),
                SelectFilter::make('subcategory')
                    ->label('Jenis')
                    ->options(fn ($livewire) => self::distinct($livewire, 'subcategory')),
                SelectFilter::make('condition')
                    ->label('Kondisi')
                    ->options(fn ($livewire) => collect(AssetCondition::forCategory(AssetCategory::tryFrom((string) ($livewire->activeTab ?? '')) ?? AssetCategory::Car))
                        ->mapWithKeys(fn (AssetCondition $c) => [$c->value => $c->getLabel()])->all()),
                SelectFilter::make('regency')->label('Kabupaten')->options(BaliRegency::class),
                TernaryFilter::make('is_featured')->label('Unggulan')->placeholder('Semua'),
                Filter::make('no_english')
                    ->label('Belum ada versi English')
                    ->query(fn ($query) => $query->where(fn ($q) => $q->whereNull('title_en')->orWhere('title_en', '')->orWhereNull('description_en')->orWhere('description_en', ''))),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Ubah'),
                ActionGroup::make([
                    Action::make('viewOnSite')
                        ->label('Lihat di website')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Asset $record) => $record->url())
                        ->openUrlInNewTab()
                        ->visible(fn (Asset $record) => ! $record->trashed() && $record->status !== PropertyStatus::Draft),
                    ReplicateAction::make()
                        ->label('Duplikat')
                        ->modalDescription('Salinan dibuat sebagai draf, tanpa foto.')
                        ->excludeAttributes(['code', 'slug', 'views_count', 'whatsapp_clicks', 'published_at', 'is_featured'])
                        ->beforeReplicaSaved(function (Asset $replica) {
                            $replica->title = str($replica->title)->limit(140, '')->append(' (salinan)')->toString();
                            $replica->status = PropertyStatus::Draft;
                        })
                        ->successRedirectUrl(fn (Asset $replica) => AssetResource::getUrl('edit', ['record' => $replica])),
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
                                ->options($saleStatuses)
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

    /**
     * Nilai unik sebuah kolom (merek / jenis) untuk kategori di tab aktif.
     *
     * @return array<string, string>
     */
    public static function distinct($livewire, string $column): array
    {
        $category = AssetCategory::tryFrom((string) ($livewire->activeTab ?? '')) ?? AssetCategory::Car;

        return Asset::query()->where('category', $category)->whereNotNull($column)->where($column, '!=', '')
            ->orderBy($column)->distinct()->pluck($column, $column)->all();
    }
}
