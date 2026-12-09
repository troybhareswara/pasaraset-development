<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Login admin (redesign Figma): layar terbelah — foto + tagline di kiri (gelap), form di kanan (putih).
 * Logika autentikasi, rate limit, dan reset password tetap dari Filament.
 */
class Login extends BaseLogin
{
    protected string $view = 'filament.admin.auth.login';

    protected Width|string|null $maxContentWidth = Width::Full;

    public function getHeading(): string|Htmlable|null
    {
        return filled($this->userUndertakingMultiFactorAuthentication) ? parent::getHeading() : 'Masuk ke panel admin';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return filled($this->userUndertakingMultiFactorAuthentication) ? parent::getSubheading() : 'Gunakan akun pemilik PasarAset.';
    }

    public function hasLogo(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            // "Ingat saya" dan "Lupa kata sandi?" satu baris, seperti desain.
            Flex::make([
                $this->getRememberFormComponent(),
                Text::make(fn () => filament()->hasPasswordReset()
                    ? new HtmlString('<a href="'.e(filament()->getRequestPasswordResetUrl()).'" class="pa-login-forgot">Lupa kata sandi?</a>')
                    : '')
                    ->grow(false),
            ])->verticallyAlignCenter(),
        ]);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Alamat email')
            ->email()
            ->required()
            ->autocomplete()
            ->autofocus();
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Kata sandi')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->autocomplete('current-password')
            ->required();
    }

    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('remember')->label('Ingat saya');
    }
}
