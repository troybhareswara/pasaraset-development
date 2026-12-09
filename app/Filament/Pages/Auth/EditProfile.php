<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Akun saya: admin mengganti nama tampilan, email login, dan kata sandi (Catatan Implementasi #33).
 * Validasi, rate limit, dan pembaruan sesi setelah ganti kata sandi tetap dari Filament.
 * "Kata sandi saat ini" wajib setiap kali email atau kata sandi diubah.
 */
class EditProfile extends BaseEditProfile
{
    protected static ?string $slug = 'akun';

    protected Width|string|null $maxContentWidth = Width::FourExtraLarge;

    public static function getLabel(): string
    {
        return 'Akun saya';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Nama, email, dan kata sandi untuk masuk ke panel admin.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->inlineLabel(false)
            ->components([
                Section::make('Profil')
                    ->description('Nama tampil di sidebar dan topbar. Email dipakai untuk masuk.')
                    ->columns(['md' => 2])
                    ->schema([
                        $this->getNameFormComponent()
                            ->label('Nama tampilan')
                            ->maxLength(60)
                            ->autofocus(false),
                        $this->getEmailFormComponent()
                            ->label('Email'),
                    ]),
                Section::make('Kata sandi')
                    ->description('Kosongkan bila tidak ingin mengganti kata sandi.')
                    ->columns(['md' => 2])
                    ->schema([
                        $this->getPasswordFormComponent()
                            ->helperText('Minimal 8 karakter.'),
                        $this->getPasswordConfirmationFormComponent(),
                    ]),
                Section::make('Konfirmasi perubahan')
                    ->description('Email atau kata sandi berubah. Masukkan kata sandi saat ini untuk menyimpan.')
                    ->visible(fn (Get $get): bool => $this->changesCredentials($get))
                    ->schema([
                        $this->getCurrentPasswordFormComponent()
                            ->belowContent(null),
                    ]),
            ]);
    }

    /** Sama dengan syarat tampil kolom "Kata sandi saat ini" bawaan Filament. */
    private function changesCredentials(Get $get): bool
    {
        return filled($get('password')) || ($get('email') !== $this->getUser()->getAttributeValue('email'));
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Akun tersimpan');
    }
}
