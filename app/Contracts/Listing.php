<?php

namespace App\Contracts;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Apa pun yang dijual/disewakan di Pasar Aset (Property, Asset).
 * Kartu, carousel beranda, tombol & pesan WhatsApp hanya bergantung pada kontrak ini.
 *
 * Atribut bersama yang juga dipakai tampilan: title, code, status (PropertyStatus), is_negotiable, published_at.
 */
interface Listing
{
    /** URL halaman detail publik. */
    public function url(): string;

    /** URL pengalihan WhatsApp (dihitung sebagai klik). */
    public function whatsappUrl(): string;

    /** "Rp 1,6 M", "Rp 350 jt/tahun" */
    public function formattedPrice(): string;

    /** "Canggu, Badung" */
    public function location(): string;

    /** Label kecil di kartu, mis. ["Dijual", "Villa"] atau ["Dijual", "Mobil"]. */
    public function badges(): array;

    /** @return list<array{label: string, short: string, card: string}> */
    public function cardSpecs(): array;

    public function cover(): ?Media;

    public function isClosed(): bool;
}
