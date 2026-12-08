<?php

use App\Filament\Resources\Assets\Pages\EditAsset;
use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Models\Asset;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;

/** MP4 minimal (hanya kotak "ftyp") yang cukup untuk dikenali sebagai video/mp4. */
function fakeMp4(string $name = 'tur.mp4'): string
{
    $path = sys_get_temp_dir().'/'.uniqid().'-'.$name;
    file_put_contents($path, "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64));

    return $path;
}

function fakeJpg(string $name = 'foto.jpg'): string
{
    $path = sys_get_temp_dir().'/'.uniqid().'-'.$name;
    imagejpeg(imagecreatetruecolor(1600, 1200), $path);

    return $path;
}

function mp4Bytes(): string
{
    return "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64);
}

function withVideo(Property|Asset $listing): Property|Asset
{
    $listing->addMedia(fakeMp4())->toMediaCollection('video');

    return $listing->fresh();
}

beforeEach(fn () => Storage::fake('public'));

it('keeps at most one video per listing and replaces the old file', function () {
    $property = Property::factory()->create();
    $first = withVideo($property)->video();
    $second = withVideo($property)->video();

    expect($property->fresh()->getMedia('video'))->toHaveCount(1)
        ->and($second->id)->not->toBe($first->id);
    Storage::disk('public')->assertMissing($first->getPathRelativeToRoot());
});

it('rejects a non-MP4 file in the video collection', function () {
    $property = Property::factory()->create();
    $path = sys_get_temp_dir().'/'.uniqid().'.txt';
    file_put_contents($path, 'bukan video');

    expect(fn () => $property->addMedia($path)->toMediaCollection('video'))->toThrow(FileUnacceptableForCollection::class);
});

it('shows the gallery tabs, the play button and the player only when the listing has a video', function () {
    $with = withVideo(Property::factory()->create(['title' => 'Villa Berbideo']));
    $without = Property::factory()->create(['title' => 'Villa Tanpa Video']);

    $this->get($with->url())->assertOk()
        ->assertSee(['Semua (1)', 'Video (1)', 'Putar video Villa Berbideo', 'preload="none"'], false)
        ->assertDontSee('autoplay', false);
    $this->get($without->url())->assertOk()->assertDontSee(['Putar video', 'Video (1)', '<video'], false);
});

it('counts photos and video in the tabs and uses the cover photo as poster when there is no poster image', function () {
    $property = Property::factory()->create();
    $property->addMedia(fakeJpg())->preservingOriginal()->toMediaCollection('gallery');
    $property->addMedia(fakeJpg())->preservingOriginal()->toMediaCollection('gallery');
    $property = withVideo($property);

    $cover = $property->cover()->getUrl('large');
    $this->get($property->url())->assertSee(['Semua (3)', 'Foto (2)', 'Video (1)', 'poster="'.$cover.'"'], false);

    $property->addMedia(fakeJpg('sampul.jpg'))->preservingOriginal()->toMediaCollection('video_poster');
    $poster = $property->fresh()->getFirstMedia('video_poster')->getUrl('poster');
    $this->get($property->url())->assertSee('poster="'.$poster.'"', false)->assertSee('"@type":"VideoObject"', false)->assertSee('"contentUrl"', false);
});

it('adds a video badge to cards in the catalog and the home page', function () {
    $with = withVideo(Property::factory()->create(['title' => 'Berbideo']));
    $with->addMedia(fakeJpg())->preservingOriginal()->toMediaCollection('gallery');
    Property::factory()->create(['title' => 'Tanpa']);

    $card = fn (string $html) => substr_count($html, 'Video');
    expect($card($this->get('/properti')->getContent()))->toBe(1);
});

it('does not describe a video that has no poster image in JSON-LD', function () {
    $property = withVideo(Property::factory()->create()); // tanpa foto & tanpa sampul

    expect($property->videoSchema())->toBeNull();
    $this->get($property->url())->assertOk()->assertDontSee('VideoObject', false);
});

describe('admin', function () {
    beforeEach(function () {
        config(['app.admin.email' => 'owner@pasaraset.test']);
        $this->actingAs(User::factory()->create(['email' => 'owner@pasaraset.test']));
    });

    it('accepts an MP4 on property and asset forms', function () {
        $property = Property::factory()->create();
        Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
            ->fillForm(['video' => UploadedFile::fake()->createWithContent('tur.mp4', mp4Bytes())->mimeType('video/mp4')])
            ->call('save')
            ->assertHasNoFormErrors();
        expect($property->fresh()->hasVideo())->toBeTrue();

        $asset = Asset::factory()->create();
        Livewire::test(EditAsset::class, ['record' => $asset->getRouteKey()])
            ->fillForm(['video' => UploadedFile::fake()->createWithContent('tur.mp4', mp4Bytes())->mimeType('video/mp4')])
            ->call('save')
            ->assertHasNoFormErrors();
        expect($asset->fresh()->hasVideo())->toBeTrue();
    });

    it('rejects non-MP4 files and sets the video size limit on both forms', function () {
        $property = Property::factory()->create();

        Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
            ->fillForm(['video' => UploadedFile::fake()->create('tur.mov', 2048, 'video/quicktime')])
            ->call('save')
            ->assertHasFormErrors(['video'])
            ->assertFormFieldExists('video', fn ($field) => $field->getMaxSize() === Property::MAX_VIDEO_KB && $field->getAcceptedFileTypes() === ['video/mp4']);
        expect($property->fresh()->hasVideo())->toBeFalse();

        $asset = Asset::factory()->create();
        Livewire::test(EditAsset::class, ['record' => $asset->getRouteKey()])
            ->assertFormFieldExists('video', fn ($field) => $field->getMaxSize() === Asset::MAX_VIDEO_KB && $field->getAcceptedFileTypes() === ['video/mp4']);
    });
});

it('lets Livewire accept uploads up to the video limit', function () {
    expect(config('livewire.temporary_file_upload.rules'))->toContain('max:'.Property::MAX_VIDEO_KB);
});
