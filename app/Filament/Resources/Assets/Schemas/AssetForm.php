<?php

namespace App\Filament\Resources\Assets\Schemas;

use App\Enums\AssetCategory;
use App\Enums\AssetCondition;
use App\Enums\BaliRegency;
use App\Enums\CarBodyType;
use App\Enums\FuelType;
use App\Enums\MotorcycleType;
use App\Enums\PropertyStatus;
use App\Enums\Transmission;
use App\Enums\VehicleFeature;
use App\Filament\Schemas\EnglishVersionSection;
use App\Models\Asset;
use App\Support\Money;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\RawJs;
use Illuminate\Support\Str;

/** Form mobil / motor / aset lainnya. Section & field mengikuti AssetCategory::FIELD_RULES. */
class AssetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                self::mainSection(),
                self::priceSection(),
                self::identitySection(),
                self::engineSection(),
                self::documentSection(),
                self::historySection(),
                Section::make('Fitur & kelengkapan')
                    ->visible(fn (Get $get) => self::has($get, 'features'))
                    ->schema([
                        CheckboxList::make('features')
                            ->hiddenLabel()
                            ->options(fn (Get $get) => collect(VehicleFeature::forCategory(self::category($get) ?? AssetCategory::Car))
                                ->mapWithKeys(fn (VehicleFeature $f) => [$f->value => $f->getLabel()])->all())
                            ->columns(['default' => 2, 'lg' => 3]),
                    ]),
                Section::make('Spesifikasi & kelengkapan')
                    ->description('Isi spesifikasi bebas sesuai jenis aset, mis. "Material: Stainless", "Daya: 10 kVA".')
                    ->visible(fn (Get $get) => self::has($get, 'specs'))
                    ->schema([
                        KeyValue::make('specs')
                            ->hiddenLabel()
                            ->keyLabel('Spesifikasi')
                            ->valueLabel('Keterangan')
                            ->keyPlaceholder('mis. Material')
                            ->valuePlaceholder('mis. Stainless steel')
                            ->addActionLabel('Tambah spesifikasi')
                            ->reorderable(),
                        Textarea::make('completeness')
                            ->label('Kelengkapan & dokumen')
                            ->placeholder('mis. Fullset: box, kartu garansi, nota pembelian')
                            ->rows(3)
                            ->maxLength(2000),
                    ]),
                Section::make('Lokasi')
                    ->description('Tanpa peta: lokasi persis dan jadwal melihat diatur lewat WhatsApp.')
                    ->columns(2)
                    ->schema([
                        Select::make('regency')
                            ->label('Kabupaten/kota')
                            ->options(BaliRegency::class)
                            ->required()
                            ->native(false),
                        TextInput::make('area')
                            ->label('Kawasan')
                            ->placeholder('mis. Canggu, Renon, Ubud')
                            ->required()
                            ->maxLength(100),
                    ]),
                Section::make('Deskripsi')
                    ->schema([
                        RichEditor::make('description')
                            ->hiddenLabel()
                            ->required()
                            ->toolbarButtons([
                                ['bold', 'italic', 'link'],
                                ['h2', 'h3'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ]),
                    ]),
                Section::make('Foto')
                    ->description('Maksimal '.Asset::MAX_PHOTOS.' foto, JPG/PNG/WebP, maks. 8 MB per foto.')
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('gallery')
                            ->hiddenLabel()
                            ->collection('gallery')
                            ->multiple()
                            ->reorderable()
                            ->maxFiles(Asset::MAX_PHOTOS)
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(8 * 1024)
                            ->imageEditor()
                            ->panelLayout('grid')
                            ->helperText('Foto pertama menjadi cover. Seret untuk mengurutkan.'),
                    ]),
                Section::make('Video (opsional)')
                    ->description('Format MP4 (H.264), maksimal '.Asset::MAX_VIDEO_MB.' MB, durasi ideal 30–90 detik. Video dari iPhone: ekspor sebagai "Most Compatible" agar bisa diputar di semua browser.')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('video')
                            ->label('Video')
                            ->collection('video')
                            ->acceptedFileTypes(['video/mp4'])
                            ->maxSize(Asset::MAX_VIDEO_KB)
                            ->maxFiles(1)
                            ->helperText('Hanya satu video. Mengunggah video baru menggantikan yang lama.'),
                        SpatieMediaLibraryFileUpload::make('video_poster')
                            ->label('Gambar sampul video')
                            ->collection('video_poster')
                            ->conversion('poster')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(8 * 1024)
                            ->maxFiles(1)
                            ->imageEditor()
                            ->helperText('Opsional. Kosong = foto cover listing dipakai sebagai sampul. Situs tidak membuat sampul otomatis dari video.'),
                    ]),
                Section::make('SEO')
                    ->description('Opsional. Jika kosong, judul dan deskripsi listing dipakai otomatis.')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('meta_title')
                            ->label('Meta title')
                            ->maxLength(70)
                            ->live(debounce: 500)
                            ->hint(fn (?string $state) => Str::length($state ?? '').'/70 karakter'),
                        Textarea::make('meta_description')
                            ->label('Meta description')
                            ->maxLength(160)
                            ->rows(3)
                            ->live(debounce: 500)
                            ->hint(fn (?string $state) => Str::length($state ?? '').'/160 karakter'),
                    ]),
                EnglishVersionSection::make(),
            ]);
    }

    private static function mainSection(): Section
    {
        return Section::make('Informasi utama')
            ->columns(2)
            ->schema([
                Select::make('category')
                    ->label('Kategori')
                    ->options(AssetCategory::class)
                    // Dari tombol "Buat" di tab Mobil/Motor/Aset Lainnya (?kategori=car).
                    ->default(fn () => AssetCategory::tryFrom((string) request('kategori')))
                    ->required()
                    ->native(false)
                    ->live()
                    // Kode listing (MB-/MT-/AL-) ditentukan saat dibuat, jadi kategori dikunci setelahnya.
                    ->disabledOn('edit')
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Kategori tidak bisa diubah setelah listing dibuat.' : null),
                TextInput::make('subcategory')
                    ->label('Jenis aset')
                    ->placeholder('mis. Jam tangan, Kapal & speedboat, Alat berat')
                    ->datalist(fn () => Asset::query()->whereNotNull('subcategory')->distinct()->orderBy('subcategory')->pluck('subcategory')->all())
                    ->maxLength(60)
                    ->visible(fn (Get $get) => self::has($get, 'subcategory'))
                    ->required(fn (Get $get) => self::requires($get, 'subcategory')),
                TextInput::make('title')
                    ->label('Judul iklan')
                    ->required()
                    ->maxLength(150)
                    // Pola judul seragam per kategori (Catatan Implementasi #22).
                    ->helperText(fn (Get $get) => match (self::category($get)) {
                        AssetCategory::Car => 'Format: {Merek} {Model} {Varian} {Tahun}, {warna/transmisi}. Contoh: Toyota Fortuner 2.5 G Diesel 2021, hitam.',
                        AssetCategory::Motorcycle => 'Format: {Merek} {Model} {Tahun}, {warna/fakta}. Contoh: Vespa Primavera 150 2022, merah.',
                        AssetCategory::Other => 'Format: {Jenis} {merek/model}, {fakta}. Contoh: Rolex Submariner Date two-tone, fullset.',
                        null => 'Pilih kategori dulu untuk melihat format judul.',
                    })
                    ->columnSpanFull()
                    ->live(onBlur: true)
                    // Slug hanya diisi otomatis saat membuat listing baru (link lama tidak boleh berubah).
                    ->afterStateUpdated(function (string $operation, ?string $state, Set $set) {
                        if ($operation === 'create') {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')
                    ->label('Slug (alamat URL)')
                    ->required()
                    ->maxLength(180)
                    ->alphaDash()
                    ->unique(ignoreRecord: true)
                    ->prefix(fn (Get $get) => '/'.(self::category($get)?->slug() ?? 'aset').'/')
                    ->helperText('Hindari mengubah slug setelah listing dibagikan, agar link lama tetap berfungsi.')
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(collect(PropertyStatus::saleOptions())->mapWithKeys(fn (PropertyStatus $s) => [$s->value => $s->getLabel()])->all())
                    ->default(PropertyStatus::Draft->value)
                    ->required()
                    ->native(false)
                    ->helperText('Draf tidak tampil di website. Aset non-properti hanya dijual.'),
                Toggle::make('is_featured')
                    ->label('Unggulan')
                    ->helperText('Tampil di section "Pilihan kami" beranda.')
                    ->inline(false),
            ]);
    }

    private static function priceSection(): Section
    {
        return Section::make('Harga jual')
            ->columns(2)
            ->schema([
                TextInput::make('price')
                    ->label('Harga')
                    ->prefix('Rp')
                    ->required()
                    ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
                    ->stripCharacters('.')
                    ->numeric()
                    ->minValue(1)
                    ->live(debounce: 500),
                Toggle::make('is_negotiable')
                    ->label('Bisa nego')
                    ->default(true)
                    ->inline(false),
                Text::make(fn (Get $get) => ($price = (int) preg_replace('/\D/', '', (string) $get('price'))) > 0
                    ? 'Pratinjau: '.Money::short($price)
                    : 'Pratinjau harga muncul setelah harga diisi.')
                    ->color('primary')
                    ->weight(FontWeight::SemiBold),
            ]);
    }

    private static function identitySection(): Section
    {
        $currentYear = (int) now()->year;

        return Section::make('Identitas')
            ->columns(['default' => 2, 'lg' => 3])
            ->visible(fn (Get $get) => self::category($get) !== null)
            ->schema([
                TextInput::make('brand')
                    ->label('Merek')
                    ->datalist(fn (Get $get) => self::category($get)?->brandSuggestions() ?? [])
                    ->maxLength(60)
                    ->visible(fn (Get $get) => self::has($get, 'brand'))
                    ->required(fn (Get $get) => self::requires($get, 'brand')),
                TextInput::make('model')
                    ->label('Model')
                    ->placeholder('mis. Fortuner, Vario 160')
                    ->maxLength(80)
                    ->visible(fn (Get $get) => self::has($get, 'model'))
                    ->required(fn (Get $get) => self::requires($get, 'model')),
                TextInput::make('variant')
                    ->label('Varian / tipe')
                    ->placeholder('mis. 2.8 VRZ 4x2, ABS')
                    ->maxLength(80)
                    ->visible(fn (Get $get) => self::has($get, 'variant')),
                TextInput::make('year')
                    ->label('Tahun')
                    ->integer()
                    ->minValue(1900)
                    ->maxValue($currentYear + 1)
                    ->visible(fn (Get $get) => self::has($get, 'year'))
                    ->required(fn (Get $get) => self::requires($get, 'year')),
                TextInput::make('color')
                    ->label('Warna')
                    ->maxLength(40)
                    ->visible(fn (Get $get) => self::has($get, 'color')),
                Select::make('condition')
                    ->label('Kondisi')
                    ->options(fn (Get $get) => collect(AssetCondition::forCategory(self::category($get) ?? AssetCategory::Other))
                        ->mapWithKeys(fn (AssetCondition $c) => [$c->value => $c->getLabel()])->all())
                    ->native(false)
                    ->visible(fn (Get $get) => self::has($get, 'condition'))
                    ->required(fn (Get $get) => self::requires($get, 'condition')),
                Select::make('car_body')
                    ->label('Tipe bodi')
                    ->options(CarBodyType::class)
                    ->native(false)
                    ->visible(fn (Get $get) => self::has($get, 'car_body'))
                    ->required(fn (Get $get) => self::requires($get, 'car_body')),
                Select::make('motorcycle_type')
                    ->label('Tipe motor')
                    ->options(MotorcycleType::class)
                    ->native(false)
                    ->visible(fn (Get $get) => self::has($get, 'motorcycle_type'))
                    ->required(fn (Get $get) => self::requires($get, 'motorcycle_type')),
            ]);
    }

    private static function engineSection(): Section
    {
        return Section::make('Mesin & performa')
            ->columns(['default' => 2, 'lg' => 3])
            ->visible(fn (Get $get) => self::has($get, 'transmission'))
            ->schema([
                Select::make('transmission')
                    ->label('Transmisi')
                    ->options(fn (Get $get) => collect(Transmission::forCategory(self::category($get) ?? AssetCategory::Car))
                        ->mapWithKeys(fn (Transmission $t) => [$t->value => $t->getLabel()])->all())
                    ->native(false)
                    ->required(fn (Get $get) => self::requires($get, 'transmission')),
                Select::make('fuel')
                    ->label('Bahan bakar')
                    ->options(FuelType::class)
                    ->native(false)
                    ->required(fn (Get $get) => self::requires($get, 'fuel')),
                TextInput::make('engine_cc')
                    ->label('Kapasitas mesin')
                    ->suffix('cc')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(65535),
                TextInput::make('mileage_km')
                    ->label('Jarak tempuh')
                    ->suffix('km')
                    ->integer()
                    ->minValue(0),
                TextInput::make('seats')
                    ->label('Kapasitas kursi')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(60)
                    ->visible(fn (Get $get) => self::has($get, 'seats')),
            ]);
    }

    private static function documentSection(): Section
    {
        return Section::make('Dokumen & legalitas')
            ->description('Hanya yang diaktifkan yang tampil di website.')
            ->columns(['default' => 2, 'lg' => 3])
            ->visible(fn (Get $get) => self::has($get, 'documents'))
            ->schema([
                Toggle::make('has_bpkb')->label('BPKB lengkap'),
                Toggle::make('bpkb_own_name')->label('BPKB atas nama sendiri'),
                Toggle::make('stnk_active')->label('STNK aktif'),
                Toggle::make('has_invoice')->label('Faktur pembelian ada'),
                Toggle::make('has_spare_key')->label('Kunci serep ada'),
                DatePicker::make('tax_valid_until')
                    ->label('Pajak berlaku sampai')
                    ->native(false)
                    ->displayFormat('d M Y'),
                TextInput::make('plate_region')
                    ->label('Wilayah plat')
                    ->placeholder('mis. DK – Bali')
                    ->helperText('Tulis wilayahnya saja, bukan nomor plat lengkap.')
                    ->maxLength(40),
            ]);
    }

    private static function historySection(): Section
    {
        return Section::make('Kondisi & riwayat')
            ->columns(['default' => 2, 'lg' => 3])
            ->visible(fn (Get $get) => self::has($get, 'history'))
            ->schema([
                TextInput::make('owner_number')
                    ->label('Pemilik ke-')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(20),
                Toggle::make('official_service')
                    ->label('Servis rutin di bengkel resmi')
                    ->inline(false),
                Toggle::make('has_service_book')
                    ->label('Buku servis tersedia')
                    ->inline(false),
                Textarea::make('condition_notes')
                    ->label('Catatan kondisi')
                    ->placeholder('mis. Lecet halus di bumper belakang, ban baru diganti.')
                    ->rows(3)
                    ->maxLength(2000)
                    ->columnSpanFull(),
            ]);
    }

    // ---- Helper ----------------------------------------------------------

    private static function category(Get $get): ?AssetCategory
    {
        return $get->enum('category', AssetCategory::class, isNullable: true);
    }

    private static function has(Get $get, string $field): bool
    {
        return (bool) self::category($get)?->hasField($field);
    }

    private static function requires(Get $get, string $field): bool
    {
        return (bool) self::category($get)?->requiresField($field);
    }
}
