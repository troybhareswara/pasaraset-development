<?php

namespace App\Filament\Widgets;

use App\Contracts\Listing;
use App\Filament\Resources\Assets\AssetResource;
use App\Filament\Resources\Properties\PropertyResource;
use App\Models\Asset;
use App\Models\Property;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;

/**
 * Dua tabel "paling banyak dilihat" (properti | mobil, motor & aset lain), berdampingan di desktop,
 * satu kartu bertab di HP (redesign Figma 02/08). Menggantikan TopPropertiesTable + TopAssetsTable.
 */
class TopListings extends Widget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.admin.widgets.top-listings';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return [
            'groups' => [
                [
                    'key' => 'properti',
                    'heading' => 'Properti paling banyak dilihat',
                    'tab' => 'Properti',
                    'allUrl' => PropertyResource::getUrl('index', ['sort' => 'views_count:desc']),
                    'rows' => Property::with('media')->orderByDesc('views_count')->limit(5)->get()
                        ->map(fn (Property $p) => $this->row($p, $p->area, PropertyResource::getUrl('edit', ['record' => $p]))),
                ],
                [
                    'key' => 'aset',
                    'heading' => 'Mobil, motor & aset lain paling dilihat',
                    'tab' => 'Mobil, motor & lainnya',
                    'allUrl' => AssetResource::getUrl('index', ['sort' => 'views_count:desc']),
                    'rows' => Asset::with('media')->orderByDesc('views_count')->limit(5)->get()
                        ->map(fn (Asset $a) => $this->row($a, $a->category->getLabel(), AssetResource::getUrl('edit', ['record' => $a]))),
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function row(Property|Asset $record, string $place, string $url): array
    {
        /** @var Model&Listing $record */
        $views = (int) $record->views_count;
        $clicks = (int) $record->whatsapp_clicks;

        return [
            'title' => $record->title,
            'meta' => $record->code.' · '.$place,
            'thumb' => $record->getFirstMediaUrl('gallery', 'thumb') ?: null,
            'url' => $url,
            'views' => Number::format($views, locale: 'id'),
            'clicks' => Number::format($clicks, locale: 'id'),
            'hasClicks' => $clicks > 0,
            'ratio' => $views > 0 ? Number::format($clicks / $views * 100, maxPrecision: 1, locale: 'id').'%' : '–',
        ];
    }
}
