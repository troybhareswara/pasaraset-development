<?php

use App\Enums\AssetCategory;
use App\Enums\AssetCondition;
use App\Enums\BaliRegency;
use App\Enums\CarBodyType;
use App\Enums\FuelType;
use App\Enums\PropertyStatus;
use App\Enums\Transmission;
use App\Filament\Resources\Assets\Pages\CreateAsset;
use App\Filament\Resources\Assets\Pages\ListAssets;
use App\Models\Asset;
use App\Models\User;
use App\Support\Settings;
use Livewire\Livewire;

// ---- Model -------------------------------------------------------------------

it('numbers asset codes per category and keeps property codes separate', function () {
    $car1 = Asset::factory()->create();
    $car2 = Asset::factory()->create();
    $motor = Asset::factory()->motorcycle()->create();
    $other = Asset::factory()->other()->create();

    expect([$car1->code, $car2->code, $motor->code, $other->code])->toBe(['MB-0001', 'MB-0002', 'MT-0001', 'AL-0001']);
});

it('creates a unique slug and sets published_at when leaving draft', function () {
    $a = Asset::factory()->draft()->create(['title' => 'Honda Brio RS']);
    $b = Asset::factory()->create(['title' => 'Honda Brio RS']);

    expect($a->slug)->toBe('honda-brio-rs')->and($b->slug)->toBe('honda-brio-rs-2')
        ->and($a->published_at)->toBeNull()->and($b->published_at)->not->toBeNull();
});

it('summarizes vehicles and other assets for cards', function () {
    $car = Asset::factory()->create(['year' => 2021, 'mileage_km' => 42000, 'transmission' => Transmission::Cvt]);
    $other = Asset::factory()->other()->create(['condition' => AssetCondition::LikeNew, 'year' => 2020]);

    expect(collect($car->cardSpecs())->pluck('card')->all())->toBe(['2021', '42.000 km', 'CVT'])
        ->and(collect($other->cardSpecs())->pluck('card')->all())->toBe(['Bekas seperti baru', '2020'])
        ->and($car->badges())->toBe(['Dijual', 'Mobil'])
        ->and($other->badges())->toBe(['Dijual', 'Peralatan usaha']);
});

it('lists only documents marked yes', function () {
    $car = Asset::factory()->create(['has_bpkb' => true, 'stnk_active' => false, 'plate_region' => 'DK – Bali', 'has_spare_key' => false]);

    expect($car->documentList())->toBe(['BPKB lengkap', 'Plat DK – Bali']);
});

// ---- Halaman publik ------------------------------------------------------------

it('renders each category catalog with only its own public listings', function () {
    $car = Asset::factory()->create(['title' => 'Mobil Tampil']);
    Asset::factory()->draft()->create(['title' => 'Mobil Draf Rahasia']);
    $motor = Asset::factory()->motorcycle()->create(['title' => 'Motor Tampil']);
    $other = Asset::factory()->other()->create(['title' => 'Genset Tampil']);

    $this->get('/mobil')->assertOk()->assertSee('Mobil dijual di Bali')->assertSee($car->title)
        ->assertDontSee(['Mobil Draf Rahasia', 'Motor Tampil', 'Genset Tampil']);
    $this->get('/motor')->assertOk()->assertSee($motor->title)->assertDontSee('Mobil Tampil');
    $this->get('/aset-lainnya')->assertOk()->assertSee($other->title)->assertDontSee('Mobil Tampil');
    $this->get('/kapal')->assertNotFound();
});

it('filters vehicles by brand, body, transmission, fuel, year and price', function () {
    Asset::factory()->create(['title' => 'Fortuner Diesel', 'brand' => 'Toyota', 'car_body' => CarBodyType::Suv, 'transmission' => Transmission::Automatic, 'fuel' => FuelType::Diesel, 'year' => 2020, 'price' => 450_000_000]);
    Asset::factory()->create(['title' => 'Brio Bensin', 'brand' => 'Honda', 'car_body' => CarBodyType::Hatchback, 'transmission' => Transmission::Manual, 'fuel' => FuelType::Gasoline, 'year' => 2016, 'price' => 120_000_000]);

    $this->get('/mobil?merek=Toyota')->assertSee('Fortuner Diesel')->assertDontSee('Brio Bensin')->assertSee('Mobil Toyota dijual di Bali');
    $this->get('/mobil?bodi=hatchback')->assertSee('Brio Bensin')->assertDontSee('Fortuner Diesel');
    $this->get('/mobil?transmisi=automatic&bbm=diesel')->assertSee('Fortuner Diesel')->assertDontSee('Brio Bensin');
    $this->get('/mobil?tahun_min=2018')->assertSee('Fortuner Diesel')->assertDontSee('Brio Bensin');
    $this->get('/mobil?harga_max=200000000')->assertSee('Brio Bensin')->assertDontSee('Fortuner Diesel');
    $this->get('/mobil?merek[]=x&tahun_min=abc&bodi=zzz')->assertOk()->assertSee(['Fortuner Diesel', 'Brio Bensin']);
});

it('filters other assets by sub-category and condition', function () {
    Asset::factory()->other()->create(['title' => 'Rolex Submariner', 'subcategory' => 'Jam tangan', 'condition' => AssetCondition::LikeNew]);
    Asset::factory()->other()->create(['title' => 'Genset Yanmar', 'subcategory' => 'Peralatan usaha', 'condition' => AssetCondition::Used]);

    $this->get('/aset-lainnya?kategori=Jam+tangan')->assertSee('Rolex Submariner')->assertDontSee('Genset Yanmar')->assertSee('Jam tangan dijual di Bali');
    $this->get('/aset-lainnya?kondisi=bekas')->assertSee('Genset Yanmar')->assertDontSee('Rolex Submariner');
});

it('shows the vehicle detail page with documents, features and the WhatsApp action', function () {
    $car = Asset::factory()->create([
        'title' => 'Pajero Sport Dakar', 'has_bpkb' => true, 'stnk_active' => false,
        'features' => ['ac', 'reverse_camera'], 'condition_notes' => 'Ban baru.',
    ]);

    $this->get($car->url())->assertOk()
        ->assertSee(['Pajero Sport Dakar', $car->code, 'BPKB lengkap', 'Kamera mundur', 'Ban baru.', 'Dokumen &amp; legalitas'], false)
        ->assertDontSee('STNK aktif')
        ->assertSee($car->whatsappUrl(), false)
        ->assertSee('"@type":"Car"', false);
});

it('redirects a wrong category URL and hides drafts', function () {
    $car = Asset::factory()->create();
    $draft = Asset::factory()->draft()->create();

    $this->get("/motor/{$car->slug}")->assertRedirect($car->url())->assertStatus(301);
    $this->get($draft->url())->assertNotFound();
    $this->get('/mobil/tidak-ada')->assertNotFound();
});

it('counts asset WhatsApp clicks and sends the listing code', function () {
    Settings::set(['whatsapp_contacts' => [['label' => 'Admin', 'number' => '081234567890']]]);
    $car = Asset::factory()->create();

    $this->get($car->whatsappUrl())
        ->assertRedirect()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertRedirectContains('wa.me/6281234567890')
        ->assertRedirectContains(rawurlencode("({$car->code})"));

    expect($car->fresh()->whatsapp_clicks)->toBe(1);
    $this->get("/motor/{$car->slug}/whatsapp")->assertNotFound();
});

it('includes category pages and public assets in the sitemap', function () {
    $car = Asset::factory()->create();
    $draft = Asset::factory()->draft()->create();

    $this->get('/sitemap.xml')->assertOk()
        ->assertSee([route('assets.index', 'mobil'), route('assets.index', 'aset-lainnya'), $car->url()], false)
        ->assertDontSee($draft->url(), false);
});

// ---- Admin -------------------------------------------------------------------

describe('admin', function () {
    beforeEach(function () {
        config(['app.admin.email' => 'owner@pasaraset.test']);
        $this->actingAs(User::factory()->create(['email' => 'owner@pasaraset.test']));
    });

    it('opens the category tabs and the create form', function () {
        Asset::factory()->create(['title' => 'Mobil di Tab']);
        Asset::factory()->motorcycle()->create(['title' => 'Motor di Tab']);

        $this->get('/admin/aset?tab=car')->assertOk();
        $this->get('/admin/aset/create?kategori=car')->assertOk();
        Livewire::withQueryParams(['tab' => 'motorcycle'])->test(ListAssets::class)
            ->assertSee('Motor di Tab')->assertDontSee('Mobil di Tab');
    });

    it('creates a car with required vehicle fields and a MB code', function () {
        Livewire::test(CreateAsset::class)
            ->fillForm([
                'category' => AssetCategory::Car->value,
                'title' => 'Toyota Innova Zenix Hybrid',
                'slug' => 'toyota-innova-zenix-hybrid',
                'status' => PropertyStatus::Available->value,
                'price' => '520000000',
                'brand' => 'Toyota', 'model' => 'Innova Zenix', 'year' => 2023,
                'condition' => AssetCondition::Used->value,
                'car_body' => CarBodyType::Mpv->value,
                'transmission' => Transmission::Cvt->value,
                'fuel' => FuelType::Hybrid->value,
                'regency' => BaliRegency::Badung->value, 'area' => 'Kuta',
                'description' => '<p>Mobil keluarga hybrid.</p>',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $asset = Asset::firstWhere('slug', 'toyota-innova-zenix-hybrid');
        expect($asset->code)->toBe('MB-0001')->and($asset->price)->toBe(520_000_000)->and($asset->fuel)->toBe(FuelType::Hybrid);
    });

    it('requires vehicle fields for cars but a sub-category for other assets', function () {
        Livewire::test(CreateAsset::class)
            ->fillForm(['category' => AssetCategory::Car->value, 'title' => 'Mobil', 'slug' => 'mobil-x', 'price' => '1', 'regency' => BaliRegency::Badung->value, 'area' => 'Kuta', 'description' => '<p>x</p>'])
            ->call('create')
            ->assertHasFormErrors(['brand' => 'required', 'model' => 'required', 'year' => 'required', 'car_body' => 'required', 'transmission' => 'required']);

        Livewire::test(CreateAsset::class)
            ->fillForm(['category' => AssetCategory::Other->value, 'title' => 'Genset', 'slug' => 'genset-x', 'price' => '1', 'regency' => BaliRegency::Badung->value, 'area' => 'Kuta', 'description' => '<p>x</p>'])
            ->call('create')
            ->assertHasFormErrors(['subcategory' => 'required', 'condition' => 'required'])
            ->assertHasNoFormErrors(['brand', 'model', 'car_body', 'transmission']);
    });
});
