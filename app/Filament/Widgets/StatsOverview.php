<?php

namespace App\Filament\Widgets;

use App\Enums\AssetCategory;
use App\Enums\PropertyStatus;
use App\Models\Asset;
use App\Models\Property;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Lima kartu statistik dasbor (redesign Figma 02/08). Kartu "Listing tersedia" berlatar gelap.
 * Angka gabungan properti + aset (mobil, motor, lainnya), seperti versi sebelumnya.
 */
class StatsOverview extends Widget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.admin.widgets.stats-overview';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $available = $this->byKind(PropertyStatus::Available);
        $reserved = $this->byKind(PropertyStatus::Reserved);
        $closed = $this->byKind(PropertyStatus::Sold, PropertyStatus::Rented);

        $views = (int) Property::sum('views_count') + (int) Asset::sum('views_count');
        $clicks = (int) Property::sum('whatsapp_clicks') + (int) Asset::sum('whatsapp_clicks');

        $availableProperties = $available['properti'] ?? 0;
        $availableOthers = $available->sum() - $availableProperties;

        return [
            'available' => [
                'value' => $available->sum(),
                'note' => $availableProperties.' properti · '.$availableOthers.' aset lain',
                'properties' => $availableProperties,
                'others' => $availableOthers,
            ],
            'reserved' => [
                'value' => $reserved->sum(),
                'note' => $this->reservedNote($reserved),
            ],
            'closed' => [
                'value' => $closed->sum(),
                'note' => $this->breakdown($closed),
            ],
            'views' => [
                'value' => Number::format($views, locale: 'id'),
                'note' => 'Semua listing',
            ],
            'clicks' => [
                'value' => Number::format($clicks, locale: 'id'),
                'note' => $views > 0
                    ? Number::format($clicks / $views * 100, maxPrecision: 1, locale: 'id').'% dari total dilihat'
                    : 'Belum ada kunjungan',
            ],
        ];
    }

    /**
     * Jumlah listing per jenis untuk status tertentu: ['properti' => 2, 'motor' => 1, ...].
     *
     * @return Collection<string, int>
     */
    private function byKind(PropertyStatus ...$statuses): Collection
    {
        $counts = collect(['properti' => Property::whereIn('status', $statuses)->count()]);

        Asset::query()->whereIn('status', $statuses)->toBase()
            ->selectRaw('category, count(*) as total')->groupBy('category')->get()
            ->each(function ($row) use ($counts) {
                $label = Str::lower(AssetCategory::from($row->category)->getLabel());
                $counts[$label] = (int) $row->total;
            });

        return $counts->filter();
    }

    /** "2 properti · 1 motor" */
    private function breakdown(Collection $counts): string
    {
        return $counts->isEmpty()
            ? 'Belum ada'
            : $counts->map(fn (int $total, string $label) => $total.' '.$label)->implode(' · ');
    }

    /** Satu booking: sebut listing-nya, kode dulu agar tetap terlihat saat teks dipotong ("PA-0012 · Rumah 3 kamar…"); lebih dari satu: rinciannya. */
    private function reservedNote(Collection $counts): string
    {
        if ($counts->sum() !== 1) {
            return $this->breakdown($counts);
        }

        $listing = Property::where('status', PropertyStatus::Reserved)->first()
            ?? Asset::where('status', PropertyStatus::Reserved)->first();

        return $listing->code.' · '.$listing->title;
    }
}
