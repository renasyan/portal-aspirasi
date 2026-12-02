<?php

declare(strict_types=1);

use App\Enums\ActivationStatus;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('WV-01 menolak login pengguna belum_aktif dan menunggu_aktivasi dengan pesan akun sedang diproses sekolah', function (ActivationStatus $status): void {
    $user = User::factory()->siswa()->create([
        'activation_status' => $status,
        'activated_at' => null,
    ]);

    $response = $this->post('/login', [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors([
        'username' => 'Akun sedang diproses sekolah',
    ]);
})->with([
    'belum_aktif' => ActivationStatus::BelumAktif,
    'menunggu_aktivasi' => ActivationStatus::MenungguAktivasi,
]);

it('tetap mengembalikan pesan kredensial gagal jika pengguna belum aktif memasukkan kata sandi salah', function (): void {
    $user = User::factory()->siswa()->belumAktif()->create();

    $response = $this->post('/login', [
        'username' => $user->username,
        'password' => 'salah-sandi',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors([
        'username' => __('auth.failed'),
    ]);
});

it('mengubah status belum_aktif menjadi menunggu_aktivasi saat reset kata sandi dan tetap menolak login sebelum diaktifkan PJ', function (): void {
    Notification::fake();

    $user = User::factory()->siswa()->belumAktif()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'SandiBaru2026',
            'password_confirmation' => 'SandiBaru2026',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('passwords.activation_submitted'));

        return true;
    });

    $user->refresh();

    expect($user->activation_status)->toBe(ActivationStatus::MenungguAktivasi)
        ->and(Hash::check('SandiBaru2026', $user->password))->toBeTrue();

    // Sebelum diaktifkan PJ, login tetap ditolak dengan pesan WV-01
    $this->post('/login', [
        'username' => $user->username,
        'password' => 'SandiBaru2026',
    ])->assertSessionHasErrors([
        'username' => 'Akun sedang diproses sekolah',
    ]);

    $this->assertGuest();
});

it('mempertahankan status aktif saat pengguna aktif mengatur ulang kata sandi dan langsung dapat login kembali', function (): void {
    Notification::fake();

    $user = User::factory()->guru()->create([
        'activation_status' => ActivationStatus::Aktif,
    ]);

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'SandiGuru2026',
            'password_confirmation' => 'SandiGuru2026',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('passwords.reset'));

        return true;
    });

    $user->refresh();

    expect($user->activation_status)->toBe(ActivationStatus::Aktif);

    $this->post('/login', [
        'username' => $user->username,
        'password' => 'SandiGuru2026',
    ])->assertRedirect(route('pengirim.home', absolute: false));

    $this->assertAuthenticatedAs($user);
});
