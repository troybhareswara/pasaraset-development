<?php

namespace App\Filament\Pages;

use App\Support\Settings;
use App\Support\WhatsApp;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Pengaturan situs (§7.4). Disimpan ke tabel settings lewat App\Support\Settings,
 * yang juga menghapus cache sehingga perubahan langsung terlihat di website.
 */
class ManageSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsVertical;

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
                    ->id('pa-set-identitas')
                    ->columns(['default' => 1, 'md' => 6])
                    ->schema([
                        TextInput::make('site_name')->label('Nama situs')->required()->maxLength(60)->columnSpan(['md' => 3]),
                        TextInput::make('tagline')->maxLength(120)->columnSpan(['md' => 3]),
                        self::imageUpload('logo', 'Logo')
                            ->helperText('PNG/WebP transparan, tinggi ±80 px. Kosong = logo teks.')
                            ->columnSpan(['md' => 2]),
                        self::imageUpload('logo_dark', 'Logo untuk latar gelap')
                            ->helperText('Dipakai di header, footer, dan panel admin.')
                            ->extraFieldWrapperAttributes(['class' => 'pa-upload-dark'])
                            ->columnSpan(['md' => 2]),
                        self::imageUpload('favicon', 'Favicon')
                            ->acceptedFileTypes(['image/png', 'image/x-icon', 'image/vnd.microsoft.icon'])
                            ->helperText('PNG persegi 512×512 atau .ico.')
                            ->columnSpan(['md' => 2]),
                    ]),
                Section::make('Kontak & WhatsApp')
                    ->id('pa-set-kontak')
                    ->afterHeader([Text::make('1–'.WhatsApp::MAX_CONTACTS.' nomor')->extraAttributes(['class' => 'pa-section-note'])])
                    ->columns(2)
                    ->schema([
                        Repeater::make('whatsapp_contacts')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Label'),
                                TableColumn::make('Nomor'),
                            ])
                            ->extraAttributes(['class' => 'pa-wa-contacts'])
                            ->helperText('Minimal 1, maksimal '.WhatsApp::MAX_CONTACTS.' nomor. Jika ada lebih dari satu, pengunjung memilih kontak saat menekan tombol WhatsApp. Urutan pertama menjadi kontak utama.')
                            ->schema([
                                TextInput::make('label')
                                    ->label('Label')
                                    ->hiddenLabel()
                                    ->required()
                                    ->maxLength(40)
                                    ->placeholder('Bli Made · Owner'),
                                TextInput::make('number')
                                    ->label('Nomor')
                                    ->hiddenLabel()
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
                Section::make('Sosial media')
                    ->id('pa-set-sosial')
                    ->description('Hanya yang diisi yang tampil di website.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('instagram_url')->label('Instagram')->url()->maxLength(255),
                        TextInput::make('facebook_url')->label('Facebook')->url()->maxLength(255),
                        TextInput::make('tiktok_url')->label('TikTok')->url()->maxLength(255),
                    ]),
                Section::make('Beranda')
                    ->id('pa-set-beranda')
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
                    ->id('pa-set-tentang')
                    ->schema([
                        Textarea::make('about_content')
                            ->label('Isi halaman Tentang')
                            ->rows(8)
                            ->maxLength(5000)
                            ->helperText('Pisahkan paragraf dengan baris kosong.'),
                    ]),
                Section::make('SEO default')
                    ->id('pa-set-seo')
                    ->schema([
                        Textarea::make('default_meta_description')
                            ->label('Meta description default')
                            ->rows(2)
                            ->maxLength(160),
                    ]),
                Section::make('Versi English')
                    ->id('pa-set-english')
                    ->description('Kosongkan jika belum ada terjemahan. Website akan menampilkan versi Indonesia.')
                    ->collapsible()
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

    public function getSubheading(): ?string
    {
        return 'Nama, logo, kontak, dan teks yang tampil di website. Versi English yang kosong memakai teks Indonesia.';
    }

    /** Redesign Figma 07: menu bagian di kiri (lompat + sorot), form di kanan, bar simpan menempel di bawah. */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Flex::make([
                View::make('filament.admin.settings.nav')
                    ->viewData(['items' => [
                        'pa-set-identitas' => 'Identitas',
                        'pa-set-kontak' => 'Kontak & WhatsApp',
                        'pa-set-sosial' => 'Sosial media',
                        'pa-set-beranda' => 'Beranda',
                        'pa-set-tentang' => 'Tentang',
                        'pa-set-seo' => 'SEO default',
                        'pa-set-english' => 'Versi English',
                    ]])
                    ->grow(false),
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Group::make([
                            View::make('filament.admin.settings.savebar-status'),
                            Actions::make([
                                Action::make('save')->label('Simpan')->submit('save')->keyBindings(['mod+s']),
                            ]),
                        ])->extraAttributes(['class' => 'pa-savebar']),
                    ]),
            ])
                ->from('lg')
                ->extraAttributes(['class' => 'pa-settings']),
        ]);
    }

    public function save(): void
    {
        // ponytail: file logo/hero lama tidak dihapus saat diganti; bersihkan storage/app/public/settings jika menumpuk.
        $state = $this->form->getState();
        $state['whatsapp_contacts'] = array_values($state['whatsapp_contacts']); // kunci acak repeater → daftar JSON
        Settings::set($state);

        Notification::make()->success()->title('Pengaturan disimpan')->send();

        // Bar simpan kembali ke status "tersimpan".
        $this->dispatch('pa-settings-saved');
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
