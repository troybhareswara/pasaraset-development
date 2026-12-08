<?php

namespace App\Filament\Resources\Properties\Schemas;

use App\Enums\BaliRegency;
use App\Enums\Certificate;
use App\Enums\Facility;
use App\Enums\Furnishing;
use App\Enums\ListingType;
use App\Enums\PriceUnit;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\Zoning;
use App\Filament\Schemas\EnglishVersionSection;
use App\Models\Property;
use App\Support\Money;
use Filament\Forms\Components\CheckboxList;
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

class PropertyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                self::mainSection(),
                self::priceSection(),
                self::locationSection(),
                self::specSection(),
                self::legalSection(),
                Section::make('6. Fasilitas')
                    ->schema([
                        CheckboxList::make('facilities')
                            ->hiddenLabel()
                            ->options(Facility::class)
                            ->columns(['default' => 2, 'lg' => 3]),
                    ]),
                Section::make('7. Deskripsi')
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
                Section::make('8. Foto')
                    ->description('Maksimal '.Property::MAX_PHOTOS.' foto, JPG/PNG/WebP, maks. 8 MB per foto.')
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('gallery')
                            ->hiddenLabel()
                            ->collection('gallery')
                            ->multiple()
                            ->reorderable()
                            ->maxFiles(Property::MAX_PHOTOS)
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(8 * 1024)
                            ->imageEditor()
                            ->panelLayout('grid')
                            ->helperText('Foto pertama menjadi cover. Seret untuk mengurutkan.'),
                    ]),
                Section::make('9. Video (opsional)')
                    ->description('Format MP4 (H.264), maksimal '.Property::MAX_VIDEO_MB.' MB, durasi ideal 30–90 detik. Video dari iPhone: ekspor sebagai "Most Compatible" agar bisa diputar di semua browser.')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('video')
                            ->label('Video')
                            ->collection('video')
                            ->acceptedFileTypes(['video/mp4'])
                            ->maxSize(Property::MAX_VIDEO_KB)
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
                Section::make('10. SEO')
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
        return Section::make('1. Informasi Utama')
            ->columns(2)
            ->schema([
                TextInput::make('title')
                    ->label('Judul')
                    ->required()
                    ->maxLength(150)
                    // Pola judul seragam (Catatan Implementasi #22).
                    ->helperText('Format: {Jenis} {fakta pembeda} di {Kawasan}. Contoh: Villa 3 kamar dengan kolam renang di Ubud.')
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
                    ->prefix('/properti/')
                    ->helperText('Hindari mengubah slug setelah listing dibagikan, agar link lama tetap berfungsi.')
                    ->columnSpanFull(),
                Select::make('listing_type')
                    ->label('Tipe listing')
                    ->options(ListingType::class)
                    ->required()
                    ->native(false)
                    ->live()
                    // Satuan harga lama mungkin tidak berlaku lagi untuk tipe baru → pilih yang pertama.
                    ->afterStateUpdated(fn (Get $get, Set $set) => $set(
                        'price_unit',
                        $get->enum('listing_type', ListingType::class, isNullable: true)?->priceUnits()[0]->value,
                    )),
                Select::make('property_type')
                    ->label('Jenis properti')
                    ->options(PropertyType::class)
                    ->required()
                    ->native(false)
                    ->live(),
                Select::make('status')
                    ->options(PropertyStatus::class)
                    ->default(PropertyStatus::Draft)
                    ->required()
                    ->native(false)
                    ->helperText('Draf tidak tampil di website.'),
                Toggle::make('is_featured')
                    ->label('Unggulan')
                    ->helperText('Tampil di section "Properti Pilihan" beranda.')
                    ->inline(false),
            ]);
    }

    private static function priceSection(): Section
    {
        return Section::make('2. Harga')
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
                Select::make('price_unit')
                    ->label('Satuan harga')
                    ->required()
                    ->native(false)
                    ->live()
                    ->options(fn (Get $get) => self::allowedPriceUnits($get))
                    // Validasi server-side §4.3: jual → total/per are, sewa → per bulan/tahun/are per tahun.
                    ->in(fn (Get $get) => array_keys(self::allowedPriceUnits($get)))
                    ->validationMessages(['in' => 'Satuan harga tidak sesuai dengan tipe listing.']),
                Toggle::make('is_negotiable')
                    ->label('Bisa nego')
                    ->default(true),
                Text::make(fn (Get $get) => self::pricePreview($get))
                    ->color('primary')
                    ->weight(FontWeight::SemiBold),
            ]);
    }

    private static function locationSection(): Section
    {
        return Section::make('3. Lokasi')
            ->columns(2)
            ->schema([
                Select::make('regency')
                    ->label('Kabupaten/kota')
                    ->options(BaliRegency::class)
                    ->required()
                    ->native(false),
                TextInput::make('area')
                    ->label('Kawasan')
                    ->placeholder('mis. Canggu, Ubud, Sanur')
                    ->required()
                    ->maxLength(100),
                TextInput::make('address')
                    ->label('Alamat (opsional)')
                    ->maxLength(255)
                    ->columnSpanFull(),
                Toggle::make('show_exact_location')
                    ->label('Tampilkan lokasi persis di peta')
                    ->helperText('Jika mati, peta hanya menunjukkan kawasan.')
                    ->columnSpanFull(),
                TextInput::make('coordinates')
                    ->label('Tempel koordinat')
                    ->placeholder('-8.6478, 115.1385')
                    ->helperText('Di Google Maps, klik kanan titik lokasi → klik koordinat untuk menyalin, lalu tempel di sini.')
                    ->dehydrated(false)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Set $set) {
                        if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', (string) $state, $m)) {
                            $set('latitude', $m[1]);
                            $set('longitude', $m[2]);
                        }
                    })
                    ->columnSpanFull(),
                TextInput::make('latitude')
                    ->numeric()
                    ->minValue(-90)
                    ->maxValue(90)
                    ->requiredWith('longitude'),
                TextInput::make('longitude')
                    ->numeric()
                    ->minValue(-180)
                    ->maxValue(180)
                    ->requiredWith('latitude'),
            ]);
    }

    private static function specSection(): Section
    {
        $field = fn (string $name, string $label) => TextInput::make($name)
            ->label($label)
            ->numeric()
            ->minValue(0)
            ->visible(fn (Get $get) => self::type($get)?->hasField($name))
            ->required(fn (Get $get) => self::type($get)?->requiresField($name));

        return Section::make('4. Spesifikasi')
            ->description('Field menyesuaikan jenis properti.')
            ->columns(['default' => 2, 'lg' => 4])
            ->schema([
                $field('land_area', 'Luas tanah')->suffix('m²'),
                $field('building_area', 'Luas bangunan')->suffix('m²'),
                $field('bedrooms', 'Kamar tidur')->integer()->maxValue(255),
                $field('bathrooms', 'Kamar mandi')->integer()->maxValue(255),
                $field('floors', 'Jumlah lantai')->integer()->maxValue(255)
                    ->label(fn (Get $get) => self::type($get) === PropertyType::Apartment ? 'Lantai unit' : 'Jumlah lantai'),
                $field('frontage', 'Lebar muka')->suffix('m'),
                $field('road_access', 'Lebar jalan akses')->suffix('m'),
                Select::make('furnishing')
                    ->label('Furnitur')
                    ->options(Furnishing::class)
                    ->native(false)
                    ->visible(fn (Get $get) => self::type($get)?->hasField('furnishing')),
                Text::make('Pilih jenis properti terlebih dahulu.')
                    ->visible(fn (Get $get) => self::type($get) === null)
                    ->columnSpanFull(),
            ]);
    }

    private static function legalSection(): Section
    {
        return Section::make('5. Legalitas')
            ->columns(3)
            ->schema([
                Select::make('certificate')
                    ->label('Sertifikat')
                    ->options(Certificate::class)
                    ->native(false)
                    ->live(),
                TextInput::make('lease_years')
                    ->label('Masa leasehold')
                    ->suffix('tahun')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(999)
                    ->visible(fn (Get $get) => self::isLeasehold($get))
                    ->required(fn (Get $get) => self::isLeasehold($get)),
                Select::make('zoning')
                    ->label('Zonasi')
                    ->options(Zoning::class)
                    ->native(false)
                    ->visible(fn (Get $get) => self::type($get)?->hasField('zoning')),
            ]);
    }

    // ---- Helper ----------------------------------------------------------

    private static function type(Get $get): ?PropertyType
    {
        return $get->enum('property_type', PropertyType::class, isNullable: true);
    }

    private static function isLeasehold(Get $get): bool
    {
        return $get->enum('certificate', Certificate::class, isNullable: true) === Certificate::Leasehold;
    }

    /** @return array<string, string> */
    private static function allowedPriceUnits(Get $get): array
    {
        $units = $get->enum('listing_type', ListingType::class, isNullable: true)?->priceUnits() ?? PriceUnit::cases();

        return collect($units)->mapWithKeys(fn (PriceUnit $unit) => [$unit->value => $unit->getLabel()])->all();
    }

    /** Pratinjau live, mis. "Pratinjau: Rp 1,6 M/are". */
    private static function pricePreview(Get $get): string
    {
        $price = (int) preg_replace('/\D/', '', (string) $get('price'));

        if ($price < 1) {
            return 'Pratinjau harga muncul setelah harga diisi.';
        }

        $unit = $get->enum('price_unit', PriceUnit::class, isNullable: true);

        return 'Pratinjau: '.Money::short($price).($unit?->suffix() ?? '');
    }
}
