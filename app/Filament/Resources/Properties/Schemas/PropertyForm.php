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
use App\Filament\Schemas\FormLayout;
use App\Models\Property;
use App\Support\Money;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\RawJs;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class PropertyForm
{
    public static function configure(Schema $schema): Schema
    {
        // Redesign Figma 04: section bernomor di kiri, kartu Publikasi + "Bagian formulir" di kanan.
        return $schema
            ->columns(1)
            ->components([
                FormLayout::make(
                    main: [
                        self::mainSection(),
                        self::priceSection(),
                        self::locationSection(),
                        self::specSection(),
                        self::legalSection(),
                        Section::make(FormLayout::heading(6, 'Fasilitas'))
                            ->id('pa-sec-fasilitas')
                            ->afterHeader([FormLayout::note(fn (Get $get) => count((array) $get('facilities')).' dipilih')])
                            ->schema([
                                CheckboxList::make('facilities')
                                    ->hiddenLabel()
                                    ->options(Facility::class)
                                    ->extraFieldWrapperAttributes(['class' => 'pa-chips'])
                                    ->live(),
                            ]),
                        Section::make(FormLayout::heading(7, 'Deskripsi'))
                            ->id('pa-sec-deskripsi')
                            ->afterHeader([FormLayout::note('Wajib', required: true)])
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
                        Section::make(FormLayout::heading(8, 'Foto'))
                            ->id('pa-sec-foto')
                            ->afterHeader([FormLayout::note(fn (Get $get) => count((array) $get('gallery')).' foto · seret untuk mengurutkan')])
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
                                    ->extraFieldWrapperAttributes(['class' => 'pa-gallery'])
                                    ->placeholder('Seret foto ke sini atau pilih dari komputer')
                                    ->helperText('JPG, PNG, atau WebP, maks. 8 MB per foto, paling banyak '.Property::MAX_PHOTOS.' foto. Foto pertama menjadi sampul.'),
                            ]),
                        Section::make(FormLayout::heading(9, 'Video'))
                            ->id('pa-sec-video')
                            ->description('Opsional · MP4, maks. '.Property::MAX_VIDEO_MB.' MB')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Text::make('Format MP4 (H.264), durasi ideal 30–90 detik. Video dari iPhone: ekspor sebagai "Most Compatible" agar bisa diputar di semua browser.')
                                    ->color('gray'),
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
                        Section::make(FormLayout::heading(10, 'SEO'))
                            ->id('pa-sec-seo')
                            ->description('Opsional · kosong = dibuat dari judul dan deskripsi')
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
                    ],
                    publication: [
                        FormLayout::status(
                            collect(PropertyStatus::cases())->mapWithKeys(fn (PropertyStatus $s) => [$s->value => $s->getLabel()])->all(),
                            PropertyStatus::Draft->value,
                        ),
                        FormLayout::featured('Tampil di "Pilihan minggu ini" beranda.'),
                    ],
                    progress: [
                        ['id' => 'pa-sec-utama', 'label' => '1. Informasi utama', 'fields' => ['title', 'slug', 'listing_type', 'property_type']],
                        ['id' => 'pa-sec-harga', 'label' => '2. Harga', 'fields' => ['price', 'price_unit']],
                        ['id' => 'pa-sec-lokasi', 'label' => '3. Lokasi', 'fields' => ['regency', 'area']],
                        ['id' => 'pa-sec-spesifikasi', 'label' => '4. Spesifikasi', 'fields' => ['land_area', 'building_area', 'bedrooms', 'bathrooms', 'floors', 'frontage', 'road_access', 'furnishing'], 'mode' => 'some'],
                        ['id' => 'pa-sec-legalitas', 'label' => '5. Legalitas', 'fields' => ['certificate', 'zoning'], 'mode' => 'some'],
                        ['id' => 'pa-sec-fasilitas', 'label' => '6. Fasilitas', 'fields' => ['facilities']],
                        ['id' => 'pa-sec-deskripsi', 'label' => '7. Deskripsi', 'fields' => ['description']],
                        ['id' => 'pa-sec-foto', 'label' => '8. Foto', 'fields' => ['gallery']],
                        ['id' => 'pa-sec-video', 'label' => '9. Video', 'fields' => ['video']],
                        ['id' => 'pa-sec-seo', 'label' => '10. SEO', 'fields' => ['meta_title', 'meta_description'], 'mode' => 'some'],
                        ['id' => 'pa-sec-english', 'label' => 'Versi English', 'fields' => ['title_en', 'description_en'], 'counted' => false],
                    ],
                ),
            ]);
    }

    private static function mainSection(): Section
    {
        return Section::make(FormLayout::heading(1, 'Informasi utama'))
            ->id('pa-sec-utama')
            ->afterHeader([FormLayout::note('Wajib', required: true)])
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
                    ->label('Alamat URL')
                    ->required()
                    ->maxLength(180)
                    ->alphaDash()
                    ->unique(ignoreRecord: true)
                    ->prefix(new HtmlString('<span class="pa-url-host">'.e(parse_url((string) config('app.url'), PHP_URL_HOST)).'</span>/properti/'))
                    ->helperText('Hindari mengubah alamat setelah listing dibagikan, agar link lama tetap berfungsi.')
                    ->columnSpanFull(),
                ToggleButtons::make('listing_type')
                    ->label('Tipe listing')
                    ->options(ListingType::class)
                    ->required()
                    ->inline()
                    ->grouped()
                    ->live()
                    ->extraFieldWrapperAttributes(['class' => 'pa-segmented'])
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
            ]);
    }

    private static function priceSection(): Section
    {
        return Section::make(FormLayout::heading(2, 'Harga'))
            ->id('pa-sec-harga')
            ->afterHeader([FormLayout::note('Wajib', required: true)])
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
                    ->helperText('Tampil sebagai "Bisa nego" di kartu dan halaman detail.')
                    ->default(true),
                Text::make(fn (Get $get) => self::pricePreview($get))
                    ->color('primary')
                    ->weight(FontWeight::SemiBold),
            ]);
    }

    private static function locationSection(): Section
    {
        return Section::make(FormLayout::heading(3, 'Lokasi'))
            ->id('pa-sec-lokasi')
            ->afterHeader([FormLayout::note('Wajib', required: true)])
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
                    ->placeholder('mis. Jl. Raya Penestanan')
                    ->maxLength(255)
                    ->columnSpanFull(),
                // Panel peta: toggle, koordinat dari Google Maps, dan pratinjau titik.
                Group::make([
                    Toggle::make('show_exact_location')
                        ->label('Tampilkan lokasi persis di peta')
                        ->helperText('Jika mati, peta hanya menunjukkan kawasan.'),
                    TextInput::make('coordinates')
                        ->label('Tempel koordinat dari Google Maps')
                        ->placeholder('-8.6478, 115.1385')
                        ->helperText('Klik kanan titik di Google Maps, salin koordinat, lalu tempel di sini. Latitude dan longitude terisi otomatis.')
                        ->dehydrated(false)
                        ->live(onBlur: true)
                        // Saat membuka listing lama, tampilkan koordinat yang tersimpan.
                        ->afterStateHydrated(function (TextInput $component, Get $get) {
                            if (filled($get('latitude')) && filled($get('longitude'))) {
                                $component->state($get('latitude').', '.$get('longitude'));
                            }
                        })
                        ->afterStateUpdated(function (?string $state, Set $set) {
                            if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', (string) $state, $m)) {
                                $set('latitude', $m[1]);
                                $set('longitude', $m[2]);
                            } elseif (blank($state)) {
                                $set('latitude', null);
                                $set('longitude', null);
                            }
                        }),
                    Grid::make(2)
                        ->schema([
                            TextInput::make('latitude')
                                ->numeric()
                                ->minValue(-90)
                                ->maxValue(90)
                                ->requiredWith('longitude')
                                ->live(onBlur: true),
                            TextInput::make('longitude')
                                ->numeric()
                                ->minValue(-180)
                                ->maxValue(180)
                                ->requiredWith('latitude')
                                ->live(onBlur: true),
                        ])
                        ->extraAttributes(['class' => 'pa-latlng']),
                    View::make('filament.admin.forms.map-preview')
                        ->viewData(fn (Get $get) => [
                            'lat' => $get('latitude'),
                            'lng' => $get('longitude'),
                        ]),
                ])
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'pa-subpanel']),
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

        return Section::make(FormLayout::heading(4, 'Spesifikasi'))
            ->id('pa-sec-spesifikasi')
            ->afterHeader([FormLayout::note('Kolom menyesuaikan jenis properti')])
            ->columns(['default' => 2, 'lg' => 3])
            ->schema([
                $field('land_area', 'Luas tanah')->suffix('m²'),
                $field('building_area', 'Luas bangunan')->suffix('m²'),
                $field('floors', 'Jumlah lantai')->integer()->maxValue(255)
                    ->label(fn (Get $get) => self::type($get) === PropertyType::Apartment ? 'Lantai unit' : 'Jumlah lantai'),
                $field('bedrooms', 'Kamar tidur')->integer()->maxValue(255)->suffix(FormLayout::stepper()),
                $field('bathrooms', 'Kamar mandi')->integer()->maxValue(255)->suffix(FormLayout::stepper()),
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
        return Section::make(FormLayout::heading(5, 'Legalitas'))
            ->id('pa-sec-legalitas')
            ->columns(2)
            ->schema([
                Select::make('certificate')
                    ->label('Sertifikat')
                    ->options(Certificate::class)
                    ->native(false)
                    ->live(),
                TextInput::make('lease_years')
                    ->label('Masa sewa')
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
