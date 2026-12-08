<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\PropertyStatus;
use App\Models\Asset;
use App\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

trait SimilarListings
{
    /** Lengkapi "serupa" sampai 3 dengan listing aktif terbaru dari kategori mana pun (properti atau aset). */
    protected function fillSimilar(Collection $similar, Model $current, int $total = 3): Collection
    {
        $need = $total - $similar->count();
        if ($need <= 0) {
            return $similar;
        }

        $extra = collect([Property::class, Asset::class])
            ->flatMap(function (string $class) use ($similar, $current, $need) {
                $skip = $similar->whereInstanceOf($class)->modelKeys();
                if ($current instanceof $class) {
                    $skip[] = $current->getKey();
                }

                return $class::public()
                    ->with('media')
                    ->whereNotIn('id', $skip)
                    ->whereNotIn('status', [PropertyStatus::Sold, PropertyStatus::Rented])
                    ->latest('published_at')
                    ->take($need)
                    ->get();
            })
            ->sortByDesc('published_at')
            ->take($need);

        return $similar->concat($extra)->values();
    }
}
