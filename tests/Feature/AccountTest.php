<?php

use App\Filament\Pages\Auth\EditProfile;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

/** Halaman Akun saya (Catatan Implementasi #33): ganti nama tampilan, email, dan kata sandi admin. */
beforeEach(function () {
    config(['app.admin.email' => 'owner@pasaraset.test']);
    $this->admin = User::factory()->admin()->create([
        'name' => 'Owner PasarAset',
        'email' => 'owner@pasaraset.test',
        'password' => 'rahasia-lama-123',
    ]);
});

it('menampilkan halaman Akun saya di dalam panel admin', function () {
    $this->actingAs($this->admin)
        ->get('/admin/akun')
        ->assertOk()
        ->assertSee('Akun saya')
        ->assertSee('Nama tampilan');
});

it('menolak halaman Akun saya untuk pengguna yang bukan admin', function () {
    $this->actingAs(User::factory()->create())->get('/admin/akun')->assertForbidden();
});

it('mengganti nama tampilan tanpa meminta kata sandi saat ini', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditProfile::class)
        ->fillForm(['name' => 'Bli Made'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->admin->refresh()->name)->toBe('Bli Made');
});

it('mewajibkan kata sandi saat ini untuk mengganti email', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'baru@pasaraset.test'])
        ->call('save')
        ->assertHasFormErrors(['currentPassword' => 'required']);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'baru@pasaraset.test', 'currentPassword' => 'salah-sekali'])
        ->call('save')
        ->assertHasFormErrors(['currentPassword']);

    expect($this->admin->refresh()->email)->toBe('owner@pasaraset.test');
});

it('tetap bisa masuk panel setelah email diganti', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'baru@pasaraset.test', 'currentPassword' => 'rahasia-lama-123'])
        ->call('save')
        ->assertHasNoFormErrors();

    $admin = $this->admin->refresh();

    expect($admin->email)->toBe('baru@pasaraset.test');
    $this->actingAs($admin)->get('/admin')->assertOk();
});

it('mengganti kata sandi dengan konfirmasi dan kata sandi saat ini', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'password' => 'rahasia-baru-456',
            'passwordConfirmation' => 'rahasia-baru-456',
            'currentPassword' => 'rahasia-lama-123',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('rahasia-baru-456', $this->admin->refresh()->password))->toBeTrue();
});

it('menolak kata sandi baru yang konfirmasinya tidak sama', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'password' => 'rahasia-baru-456',
            'passwordConfirmation' => 'beda-789',
            'currentPassword' => 'rahasia-lama-123',
        ])
        ->call('save')
        ->assertHasFormErrors(['password']);

    expect(Hash::check('rahasia-lama-123', $this->admin->refresh()->password))->toBeTrue();
});

it('tidak menimpa akun admin yang sudah ada saat seeder dijalankan lagi', function () {
    $this->admin->forceFill(['email' => 'baru@pasaraset.test'])->save();
    config(['app.admin.password' => 'password-dari-env']);

    $this->seed(AdminUserSeeder::class);

    expect(User::count())->toBe(1)
        ->and(Hash::check('rahasia-lama-123', $this->admin->refresh()->password))->toBeTrue();
});

it('membuat akun admin dari .env bila belum ada admin', function () {
    $this->admin->delete();
    config(['app.admin.name' => 'Owner Baru', 'app.admin.password' => 'password-dari-env']);

    $this->seed(AdminUserSeeder::class);

    $admin = User::sole();
    expect($admin->is_admin)->toBeTrue()
        ->and($admin->email)->toBe('owner@pasaraset.test');
});
