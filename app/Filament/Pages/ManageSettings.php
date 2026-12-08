<?php

namespace App\Filament\Pages;

use App\Support\Settings;
use App\Support\WhatsApp;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Pengaturan situs (§7.4). Disimpan ke tabel settings lewat App\Support\Settings,
 * yang juga menghapus cache sehingga perubahan langsung terlihat di website.
 */
class ManageSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan Situs';

    protected static ?string $title = 'Pengaturan Situs';

    protected static ?string $slug = 'pengaturan';

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $data = array_intersect_key(Settings::all() + Settings::DEFAULTS, Settings::DEFAULTS);
        $data['whatsapp_contacts'] = json_decode((string) $data['whatsapp_contacts'], true) ?: [['label' => '', 'number' => '']];

        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Identitas')
                    ->columns(3)
                    ->schema([
                        TextInput::make('site_name')->label('Nama situs')->required()->maxLength(60),
                        TextInput::make('tagline')->maxLength(120)->columnSpan(2),
                        self::imageUpload('logo', 'Logo')
                            ->helperText('PNG/WebP transparan, tinggi ±80 px. Kosong = logo teks.'),
                        self::imageUpload('logo_dark', 'Logo untuk latar gelap')
                            ->helperText('Opsional, dipakai di footer.'),
                        self::imageUpload('favicon', 'Favicon')
                            ->acceptedFileTypes(['image/png', 'image/x-icon', 'image/vnd.microsoft.icon'])
                            ->helperText('PNG persegi 512×512 atau .ico.'),
                    ]),
                Section::make('Kontak & WhatsApp')
                    ->columns(2)
                    ->schema([
                        Repeater::make('whatsapp_contacts')
                            ->label('Kontak WhatsApp')
                            ->helperText('Minimal 1, maksimal '.WhatsApp::MAX_CONTACTS.' nomor. Jika ada lebih dari satu, pengunjung memilih kontak saat menekan tombol WhatsApp. Urutan pertama menjadi kontak utama.')
                            ->schema([
                                TextInput::make('label')
                                    ->label('Label')
                                    ->required()
                                    ->maxLength(40)
                                    ->placeholder('Bli Made · Owner'),
                                TextInput::make('number')
                                    ->label('Nomor')
                                    ->tel()
                                    ->required()
                                    ->placeholder('0812 3456 7890')
                                    ->regex('/^(\+?62|0)8[\d\s\-]{7,15}$/')
                                    ->validationMessages(['regex' => 'Gunakan nomor HP Indonesia, mis. 0812 3456 7890 atau +62 812 3456 7890.'])
                                    ->dehydrateStateUsing(fn (?string $state) => WhatsApp::normalize($state)),
                            ])
                            ->columns(2)
                            ->minItems(1)
                            ->maxItems(WhatsApp::MAX_CONTACTS)
                            ->reorderable()
                            ->addActionLabel('Tambah kontak')
                            ->itemLabel(fn (array $state) => $state['label'] ?: null)
                            ->columnSpanFull(),
                        TextInput::make('phone')->label('Telepon')->tel()->maxLength(30),
                        Textarea::make('whatsapp_template')
                            ->label('Template pesan WhatsApp')
                            ->required()
                            ->rows(2)
                            ->maxLength(500)
                            ->helperText('Placeholder: {title} judul, {code} kode listing, {url} link listing, {price} harga.')
                            ->columnSpanFull(),
                        TextInput::make('email')->email()->maxLength(120),
                        Textarea::make('address')->label('Alamat kantor')->rows(2)->maxLength(255),
                    ]),
                Section::make('Sosial Media')
                    ->description('Hanya yang diisi yang tampil di website.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('instagram_url')->label('Instagram')->url()->maxLength(255),
                        TextInput::make('facebook_url')->label('Facebook')->url()->maxLength(255),
                        TextInput::make('tiktok_url')->label('TikTok')->url()->maxLength(255),
                    ]),
                Section::make('Beranda')
                    ->columns(2)
                    ->schema([
                        TextInput::make('hero_title')->label('Judul hero')->required()->maxLength(80),
                        Textarea::make('hero_subtitle')->label('Subjudul hero')->rows(2)->maxLength(200),
                        self::imageUpload('hero_image', 'Foto hero')
                            ->maxSize(5 * 1024)
                            ->helperText('Landscape, min. lebar 1600 px. Kosong = cover listing unggulan.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Tentang')
                    ->schema([
                        Textarea::make('about_content')
                            ->label('Isi halaman Tentang')
                            ->rows(8)
                            ->maxLength(5000)
                            ->helperText('Pisahkan paragraf dengan baris kosong.'),
                    ]),
                Section::make('SEO default')
                    ->schema([
                        Textarea::make('default_meta_description')
                            ->label('Meta description default')
                            ->rows(2)
                            ->maxLength(160),
                    ]),
                Section::make('Versi English')
                    ->description('Kosongkan jika belum ada terjemahan. Website akan menampilkan versi Indonesia.')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        TextInput::make('tagline_en')->label('Tagline (EN)')->maxLength(120)->columnSpanFull(),
                        TextInput::make('hero_title_en')->label('Judul hero (EN)')->maxLength(80),
                        Textarea::make('hero_subtitle_en')->label('Subjudul hero (EN)')->rows(2)->maxLength(200),
                        Textarea::make('about_content_en')
                            ->label('Isi halaman Tentang (EN)')
                            ->rows(6)
                            ->maxLength(5000)
                            ->helperText('Pisahkan paragraf dengan baris kosong.')
                            ->columnSpanFull(),
                        Textarea::make('default_meta_description_en')->label('Meta description default (EN)')->rows(2)->maxLength(160)->columnSpanFull(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        // ponytail: file logo/hero lama tidak dihapus saat diganti; bersihkan storage/app/public/settings jika menumpuk.
        $state = $this->form->getState();
        $state['whatsapp_contacts'] = array_values($state['whatsapp_contacts']); // kunci acak repeater → daftar JSON
        Settings::set($state);

        Notification::make()->success()->title('Pengaturan disimpan')->send();
    }

    private static function imageUpload(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->image()
            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
            ->maxSize(2 * 1024)
            ->disk('public')
            ->directory('settings')
            ->visibility('public');
    }
}
