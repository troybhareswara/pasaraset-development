<?php

namespace App\Filament\Concerns;

/**
 * Filter cepat di toolbar tabel (redesign Figma 03/05): 2–3 select ("Tipe: Semua", "Status: Semua", ...) langsung di samping
 * kolom cari; filter lain tetap di tombol "Filter lain". Select terikat ke state filter tabel Filament
 * (`tableFilters.{nama}.value`), jadi filter dropdown, indikator filter, dan URL tetap sinkron.
 *
 * Dirender oleh resources/views/filament/admin/table/quick-filters.blade.php (render hook TOOLBAR_SEARCH_AFTER).
 */
trait HasQuickFilters
{
    /**
     * Nama filter tabel (SelectFilter) => label pendek & pilihan.
     *
     * @return array<string, array{label: string, options: array<string, string>}>
     */
    abstract public function getQuickFilters(): array;
}
