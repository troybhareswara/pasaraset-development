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
use App\Filament\Schemas\FormLayout;
use App\Models\Asset;
use App\Support\Money;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\RawJs;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Form mobil / motor / aset lainnya. Section & field mengikuti AssetCategory::FIELD_RULES.
 * Tata letak redesign Figma 06: section bernomor (nomor ikut section yang tampil untuk kategori), kartu Publikasi di kanan.
 */
class AssetForm
{
    /**
     * Urutan section dan kapan tampil. Nomor di judul section dihitung dari section yang tampil untuk kategori aktif.
     *
     * @return array<string, \Closure(Get): bool>
     */
    private static function sections(): array
    {
        return [
            'utama' => fn () => true,
            'harga' => fn () => true,
            'lokasi' => fn () => true,
            'identitas' => fn (Get $get) => self::has($get, 'year'),
            'dokumen' => fn (Get $get) => self::has($get, 'documents'),
            'fitur' => fn (Get $get) => self::has($get, 'features'),
            'spesifikasi' => fn (Get $get) => self::has($get, 'specs'),
            'riwayat' => fn (Get $get) => self::has($get, 'history'),
            'deskripsi' => fn () => true,
            'foto' => fn () => true,
            'video' => fn () => true,
            'seo' => fn () => true,
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                FormLayout::make(
                    main: [
                        self::mainSection(),
                        self::priceSection(),
                        self::locationSection(),
                        self::identitySection(),
                        self::documentSection(),
                        Section::make(fn (Get $get) => self::heading($get, 'fitur', 'Fitur & kelengkapan'))
                            ->id('pa-sec-fitur')
                            ->visible(fn (Get $get) => self::has($get, 'features'))
                            ->afterHeader([FormLayout::note(fn (Get $get) => count((array) $get('features')).' dipilih')])
                            ->schema([
                                CheckboxList::make('features')
                                    ->hiddenLabel()
                                    ->options(fn (Get $get) => collect(VehicleFeature::forCategory(self::category($get) ?? AssetCategory::Car))
                                        ->mapWithKeys(fn (VehicleFeature $f) => [$f->value => $f->getLabel()])->all())
                                    ->extraFieldWrapperAttributes(['class' => 'pa-chips'])
                                    ->live(),
                            ]),
                        Section::make(fn (Get $get) => self::heading($get, 'spesifikasi', 'Spesifikasi & kelengkapan'))
                            ->id('pa-sec-spesifikasi')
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
                        self::historySection(),
                        Section::make(fn (Get $get) => self::heading($get, 'deskripsi', 'Deskripsi'))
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
                        Section::make(fn (Get $get) => self::heading($get, 'foto', 'Foto'))
                            ->id('pa-sec-foto')
                            ->afterHeader([FormLayout::note(fn (Get $get) => count((array) $get('gallery')).' foto · seret untuk mengurutkan')])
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
                                    ->extraFieldWrapperAttributes(['class' => 'pa-gallery'])
                                    ->placeholder('Seret foto ke sini atau pilih dari komputer')
                                    ->helperText('JPG, PNG, atau WebP, maks. 8 MB per foto, paling banyak '.Asset::MAX_PHOTOS.' foto. Foto pertama menjadi sampul.'),
                            ]),
                        Section::make(fn (Get $get) => self::heading($get, 'video', 'Video'))
                            ->id('pa-sec-video')
                            ->description('Opsional · MP4, maks. '.Asset::MAX_VIDEO_MB.' MB')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Text::make('Format MP4 (H.264), durasi ideal 30–90 detik. Video dari iPhone: ekspor sebagai "Most Compatible" agar bisa diputar di semua browser.')
                                    ->color('gray'),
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
                        Section::make(fn (Get $get) => self::heading($get, 'seo', 'SEO'))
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
                        FormLayout::status(
                            collect(PropertyStatus::saleOptions())->mapWithKeys(fn (PropertyStatus $s) => [$s->value => $s->getLabel()])->all(),
                            PropertyStatus::Draft->value,
                        )->helperText('Draf tidak tampil di website. Aset non-properti hanya dijual.'),
                        FormLayout::featured('Tampil di "Pilihan minggu ini" beranda.'),
                    ],
                    progress: self::progress(),
                ),
            ]);
    }

    /** Daftar "Bagian formulir" untuk panel kanan, mengikuti section yang tampil. */
    private static function progress(): array
    {
        $item = fn (string $key, string $label, array $fields, string $mode = 'every') => [
            'id' => 'pa-sec-'.$key,
            'label' => fn (Get $get) => self::number($get, $key).'. '.($key === 'identitas' && self::has($get, 'transmission') ? 'Identitas & mesin' : $label),
            'fields' => $fields,
            'mode' => $mode,
            'visible' => fn (Get $get) => (self::sections()[$key])($get),
        ];

        $items = [
            $item('utama', 'Informasi utama', ['title', 'slug', 'condition']),
            $item('harga', 'Harga jual', ['price']),
            $item('lokasi', 'Lokasi', ['regency', 'area']),
            $item('identitas', 'Identitas', ['year', 'model', 'transmission', 'fuel', 'mileage_km', 'engine_cc'], 'some'),
            $item('dokumen', 'Dokumen & legalitas', ['plate_region', 'tax_valid_until', 'has_bpkb', 'stnk_active'], 'some'),
            $item('fitur', 'Fitur & kelengkapan', ['features']),
            $item('spesifikasi', 'Spesifikasi & kelengkapan', ['specs', 'completeness'], 'some'),
            $item('riwayat', 'Kondisi & riwayat', ['owner_number', 'condition_notes', 'official_service', 'has_service_book'], 'some'),
            $item('deskripsi', 'Deskripsi', ['description']),
            $item('foto', 'Foto', ['gallery']),
            $item('video', 'Video', ['video']),
            $item('seo', 'SEO', ['meta_title', 'meta_description'], 'some'),
        ];

        // Nomor di label mengikuti section yang tampil untuk kategori aktif.
        return [
            ...$items,
            ['id' => 'pa-sec-english', 'label' => 'Versi English', 'fields' => ['title_en', 'description_en'], 'counted' => false],
        ];
    }

    /** "3" untuk section ketiga yang tampil pada kategori aktif. */
    public static function number(Get $get, string $key): int
    {
        $n = 0;

        foreach (self::sections() as $name => $visible) {
            if ($visible($get)) {
                $n++;
            }

            if ($name === $key) {
                break;
            }
        }

        return $n;
    }

    private static function heading(Get $get, string $key, string $title): HtmlString
    {
        return FormLayout::heading(self::number($get, $key), $title);
    }

    private static function mainSection(): Section
    {
        return Section::make(fn (Get $get) => self::heading($get, 'utama', 'Informasi utama'))
            ->id('pa-sec-utama')
            ->afterHeader([FormLayout::note('Wajib', required: true)])
            // Tiga pilihan kondisi (aset lainnya) butuh satu baris penuh; Baru/Bekas (kendaraan) muat berdampingan dengan Merek.
            ->columns(fn (Get $get) => ['lg' => count(AssetCondition::forCategory(self::category($get) ?? AssetCategory::Other)) > 2 ? 1 : 2])
            ->schema([
                TextInput::make('title')
                    ->label('Judul')
                    ->required()
                    ->maxLength(150)
                    // Pola judul seragam per kategori (Catatan Implementasi #22).
                    ->helperText(fn (Get $get) => match (self::category($get)) {
                        AssetCategory::Car => 'Format: {Merek} {Model} {Tahun}, {warna}. Contoh: Toyota Fortuner 2.5 G Diesel 2021, hitam.',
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
                    ->label('Alamat URL')
                    ->required()
                    ->maxLength(180)
                    ->alphaDash()
                    ->unique(ignoreRecord: true)
                    ->prefix(fn (Get $get) => new HtmlString('<span class="pa-url-host">'.e(parse_url((string) config('app.url'), PHP_URL_HOST)).'</span>/'.e(self::category($get)?->slug() ?? 'aset').'/'))
                    ->helperText('Hindari mengubah alamat setelah listing dibagikan, agar link lama tetap berfungsi.')
                    ->columnSpanFull(),
                TextInput::make('subcategory')
                    ->label('Jenis aset')
                    ->placeholder('mis. Jam tangan, Kapal & speedboat, Alat berat')
                    ->datalist(fn () => Asset::query()->whereNotNull('subcategory')->distinct()->orderBy('subcategory')->pluck('subcategory')->all())
                    ->maxLength(60)
                    ->visible(fn (Get $get) => self::has($get, 'subcategory'))
                    ->required(fn (Get $get) => self::requires($get, 'subcategory'))
                    ->columnSpanFull(),
                ToggleButtons::make('condition')
                    ->label('Kondisi')
                    ->options(fn (Get $get) => collect(AssetCondition::forCategory(self::category($get) ?? AssetCategory::Other))
                        ->mapWithKeys(fn (AssetCondition $c) => [$c->value => $c->getLabel()])->all())
                    ->inline()
                    ->grouped()
                    ->extraFieldWrapperAttributes(['class' => 'pa-segmented'])
                    ->visible(fn (Get $get) => self::has($get, 'condition'))
                    ->required(fn (Get $get) => self::requires($get, 'condition')),
                TextInput::make('brand')
                    ->label('Merek')
                    ->datalist(fn (Get $get) => self::category($get)?->brandSuggestions() ?? [])
                    ->maxLength(60)
                    ->visible(fn (Get $get) => self::has($get, 'brand'))
                    ->required(fn (Get $get) => self::requires($get, 'brand')),
            ]);
    }

    private static function priceSection(): Section
    {
        return Section::make(fn (Get $get) => self::heading($get, 'harga', 'Harga jual'))
            ->id('pa-sec-harga')
            ->afterHeader([FormLayout::note('Wajib', required: true)])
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
                    ->helperText('Tampil sebagai "Bisa nego" di kartu dan halaman detail.')
                    ->default(true),
                Text::make(fn (Get $get) => ($price = (int) preg_replace('/\D/', '', (string) $get('price'))) > 0
                    ? 'Pratinjau: '.Money::short($price)
                    : 'Pratinjau harga muncul setelah harga diisi.')
                    ->color('primary')
                    ->weight(FontWeight::SemiBold),
            ]);
    }

    private static function locationSection(): Section
    {
        return Section::make(fn (Get $get) => self::heading($get, 'lokasi', 'Lokasi'))
            ->id('pa-sec-lokasi')
            ->afterHeader([FormLayout::note('Wajib', required: true)])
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
            ]);
    }

    private static function identitySection(): Section
    {
        $currentYear = (int) now()->year;

        return Section::make(fn (Get $get) => self::heading($get, 'identitas', self::has($get, 'transmission') ? 'Identitas & mesin' : 'Identitas'))
            ->id('pa-sec-identitas')
            ->afterHeader([FormLayout::note('Kolom menyesuaikan kategori')])
            ->columns(['default' => 2, 'lg' => 3])
            ->visible(fn (Get $get) => self::has($get, 'year'))
            ->schema([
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
                TextInput::make('year')
                    ->label('Tahun')
                    ->integer()
                    ->minValue(1900)
                    ->maxValue($currentYear + 1)
                    ->visible(fn (Get $get) => self::has($get, 'year'))
                    ->required(fn (Get $get) => self::requires($get, 'year')),
                TextInput::make('mileage_km')
                    ->label('Jarak tempuh')
                    ->suffix('km')
                    ->integer()
                    ->minValue(0)
                    ->visible(fn (Get $get) => self::has($get, 'mileage_km')),
                TextInput::make('engine_cc')
                    ->label('Kapasitas mesin')
                    ->suffix('cc')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(65535)
                    ->visible(fn (Get $get) => self::has($get, 'engine_cc')),
                TextInput::make('seats')
                    ->label('Kapasitas kursi')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(60)
                    ->suffix(FormLayout::stepper())
                    ->visible(fn (Get $get) => self::has($get, 'seats')),
                Select::make('transmission')
                    ->label('Transmisi')
                    ->options(fn (Get $get) => collect(Transmission::forCategory(self::category($get) ?? AssetCategory::Car))
                        ->mapWithKeys(fn (Transmission $t) => [$t->value => $t->getLabel()])->all())
                    ->native(false)
                    ->visible(fn (Get $get) => self::has($get, 'transmission'))
                    ->required(fn (Get $get) => self::requires($get, 'transmission')),
                Select::make('fuel')
                    ->label('Bahan bakar')
                    ->options(FuelType::class)
                    ->native(false)
                    ->visible(fn (Get $get) => self::has($get, 'fuel'))
                    ->required(fn (Get $get) => self::requires($get, 'fuel')),
                TextInput::make('color')
                    ->label('Warna')
                    ->maxLength(40)
                    ->visible(fn (Get $get) => self::has($get, 'color')),
            ]);
    }

    private static function documentSection(): Section
    {
        return Section::make(fn (Get $get) => self::heading($get, 'dokumen', 'Dokumen & legalitas'))
            ->id('pa-sec-dokumen')
            ->afterHeader([FormLayout::note('Yang dicentang tampil di website')])
            ->columns(2)
            ->visible(fn (Get $get) => self::has($get, 'documents'))
            ->schema([
                TextInput::make('plate_region')
                    ->label('Plat wilayah')
                    ->placeholder('mis. DK – Bali')
                    ->helperText('Tulis wilayahnya saja, bukan nomor plat lengkap.')
                    ->maxLength(40),
                DatePicker::make('tax_valid_until')
                    ->label('Pajak berlaku s/d')
                    ->native(false)
                    ->displayFormat('F Y'),
                Group::make([
                    Checkbox::make('has_bpkb')->label('BPKB lengkap'),
                    Checkbox::make('bpkb_own_name')->label('BPKB atas nama sendiri'),
                    Checkbox::make('stnk_active')->label('STNK aktif'),
                    Checkbox::make('has_invoice')->label('Faktur pembelian ada'),
                    Checkbox::make('has_spare_key')->label('Kunci serep ada'),
                ])
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'pa-chips pa-chips-group']),
            ]);
    }

    private static function historySection(): Section
    {
        return Section::make(fn (Get $get) => self::heading($get, 'riwayat', 'Kondisi & riwayat'))
            ->id('pa-sec-riwayat')
            ->columns(['default' => 2, 'lg' => 3])
            ->visible(fn (Get $get) => self::has($get, 'history'))
            ->schema([
                TextInput::make('owner_number')
                    ->label('Pemilik ke-')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(20)
                    ->suffix(FormLayout::stepper()),
                // Fieldset + legend: chip punya judul sejajar label "Pemilik ke-", dan pembaca layar membacanya sebagai satu grup.
                Fieldset::make('Riwayat servis')
                    ->contained(false)
                    ->columns(1)
                    ->columnSpan(['default' => 2, 'lg' => 2])
                    ->extraAttributes(['class' => 'pa-fieldset-plain'])
                    ->schema([
                        Group::make([
                            Checkbox::make('official_service')->label('Servis rutin di bengkel resmi'),
                            Checkbox::make('has_service_book')->label('Buku servis tersedia'),
                        ])->extraAttributes(['class' => 'pa-chips pa-chips-group']),
                    ]),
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
