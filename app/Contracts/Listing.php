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

    /** URL pengalihan WhatsApp ke kontak ke-$contact (dihitung sebagai klik). */
    public function whatsappUrl(int $contact = 0): string;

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

    /** Punya video (maksimal 1, MP4 unggahan owner)? */
    public function hasVideo(): bool;

    /** Judul sesuai bahasa aktif (EN bila terisi, selain itu Indonesia). */
    public function displayTitle(): string;

    /** Deskripsi sesuai bahasa aktif, sudah disanitasi. */
    public function displayDescriptionHtml(): string;
}
