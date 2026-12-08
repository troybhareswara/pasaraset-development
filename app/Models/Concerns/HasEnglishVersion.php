<?php

namespace App\Models\Concerns;

use App\Support\Html;
use Illuminate\Support\Str;

/**
 * Versi English opsional (title_en, description_en, meta_title_en, meta_description_en).
 * Saat locale "en" dan kolom EN terisi, tampilan memakai EN; selain itu kembali ke Indonesia.
 * WhatsApp dan slug tetap Indonesia (Catatan Implementasi #23).
 */
trait HasEnglishVersion
{
    private function english(string $field, string $fallbackField): ?string
    {
        if (app()->getLocale() === 'en' && filled($this->{$field})) {
            return $this->{$field};
        }

        return $this->{$fallbackField};
    }

    /** Query tombol WhatsApp: kontak pilihan dan penanda pengunjung English agar pesan diberi "(EN)". */
    private function whatsappQuery(int $contact): array
    {
        return array_filter([
            'kontak' => $contact > 0 ? $contact : null,
            'bahasa' => app()->getLocale() === 'en' ? 'en' : null,
        ]);
    }

    public function displayTitle(): string
    {
        return $this->english('title_en', 'title');
    }

    /** Deskripsi rich text sesuai bahasa, sudah disanitasi, aman untuk {!! !!}. */
    public function displayDescriptionHtml(): string
    {
        return Html::sanitize($this->english('description_en', 'description'));
    }

    public function displayDescriptionText(int $limit): string
    {
        return Str::limit(trim(html_entity_decode(strip_tags($this->english('description_en', 'description')))), $limit);
    }

    public function displayMetaTitle(): ?string
    {
        return $this->english('meta_title_en', 'meta_title');
    }

    public function displayMetaDescription(): ?string
    {
        return $this->english('meta_description_en', 'meta_description');
    }

    /** Sudah ada terjemahan English (judul dan deskripsi terisi)? */
    public function hasEnglish(): bool
    {
        return filled($this->title_en) && filled($this->description_en);
    }
}
