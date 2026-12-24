<?php

declare(strict_types=1);

use App\Enums\ActivationStatus;
use App\Mail\AccountActivationMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    Mail::fake();
});

it('menampilkan halaman registrasi dengan pilihan peran siswa, orang tua, dan guru saja', function (): void {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee(__('register.submit_button'))
        ->assertSee(__('auth.role_siswa'))
        ->assertSee(__('auth.role_ortu'))
        ->assertSee(__('auth.role_guru'))
        ->assertDontSee(__('auth.role_petugas'))
        ->assertDontSee('name="password"', false);
});

it('menampilkan tautan registrasi di halaman login', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee(route('register'));
});

it('mengirim tautan aktivasi ke email terdata saat siswa belum aktif registrasi dengan NISN', function (): void {
    $siswa = User::factory()->siswa()->belumAktif()->create([
        'username' => '0011234567890',
        'email' => 'nadia.putri@gmail.com',
    ]);

    $this->post(route('register'), ['account_type' => 'siswa', 'identifier' => '1234567890'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'na*********@gmail.com'));

    Mail::assertSent(AccountActivationMail::class, 1);
    Mail::assertSent(AccountActivationMail::class, fn (AccountActivationMail $mail): bool => $mail->hasTo('nadia.putri@gmail.com')
        && $mail->user->is($siswa)
        && str_contains($mail->activationUrl, 'reset-password'));

    // Registrasi saja belum mengaktifkan akun.
    expect($siswa->refresh()->activation_status)->toBe(ActivationStatus::BelumAktif);
});

it('memakai awalan username sesuai peran: orang tua 002 dan guru tanpa awalan', function (): void {
    $ortu = User::factory()->ortu()->belumAktif()->create(['username' => '0021234567890']);
    $guru = User::factory()->guru()->belumAktif()->create(['username' => '198501012010011011']);

    $this->post(route('register'), ['account_type' => 'ortu', 'identifier' => '1234567890'])->assertSessionHasNoErrors();
    $this->post(route('register'), ['account_type' => 'guru', 'identifier' => '198501012010011011'])->assertSessionHasNoErrors();

    Mail::assertSent(AccountActivationMail::class, fn (AccountActivationMail $mail): bool => $mail->user->is($ortu));
    Mail::assertSent(AccountActivationMail::class, fn (AccountActivationMail $mail): bool => $mail->user->is($guru));
});

it('menolak registrasi jika NISN tidak cocok dengan peran yang dipilih', function (): void {
    User::factory()->siswa()->belumAktif()->create(['username' => '0011234567890']);

    // NISN siswa tetapi memilih orang tua → dicari 0021234567890 → tidak ada.
    $this->post(route('register'), ['account_type' => 'ortu', 'identifier' => '1234567890'])
        ->assertSessionHasErrors(['identifier' => __('register.not_found')]);

    $this->post(route('register'), ['account_type' => 'siswa', 'identifier' => '9999999999'])
        ->assertSessionHasErrors(['identifier' => __('register.not_found')]);

    Mail::assertNothingSent();
});

it('menolak peran petugas dan format NISN yang salah', function (array $payload): void {
    $this->post(route('register'), $payload)->assertSessionHasErrors();

    Mail::assertNothingSent();
})->with([
    'petugas' => [['account_type' => 'pj', 'identifier' => 'pj.demo']],
    'nisn 9 digit' => [['account_type' => 'siswa', 'identifier' => '123456789']],
    'nisn berhuruf' => [['account_type' => 'siswa', 'identifier' => '12345abcde']],
    'kosong' => [['account_type' => 'siswa', 'identifier' => '']],
]);

it('tidak mengirim tautan untuk akun petugas walau usernamenya cocok', function (): void {
    User::factory()->pj()->create(['username' => '198501012010011099', 'activation_status' => ActivationStatus::BelumAktif]);

    $this->post(route('register'), ['account_type' => 'guru', 'identifier' => '198501012010011099'])
        ->assertSessionHasErrors(['identifier' => __('register.not_found')]);

    Mail::assertNothingSent();
});

it('menolak registrasi akun yang sudah aktif', function (): void {
    User::factory()->siswa()->create(['username' => '0011234567890', 'activation_status' => ActivationStatus::Aktif]);

    $this->post(route('register'), ['account_type' => 'siswa', 'identifier' => '1234567890'])
        ->assertSessionHasErrors(['identifier' => __('register.already_active')]);

    Mail::assertNothingSent();
});

it('meminta pengguna menghubungi PJ jika email belum terdata atau tidak valid', function (string $email): void {
    User::factory()->siswa()->belumAktif()->create(['username' => '0011234567890', 'email' => $email]);

    $this->post(route('register'), ['account_type' => 'siswa', 'identifier' => '1234567890'])
        ->assertSessionHasErrors(['identifier' => __('register.email_missing')]);

    Mail::assertNothingSent();
})->with([
    'kosong' => [''],
    'tidak valid' => ['bukan-email'],
]);

it('menahan permintaan tautan ulang dalam 1 menit lalu mengizinkannya lagi', function (): void {
    User::factory()->siswa()->belumAktif()->create(['username' => '0011234567890']);
    $payload = ['account_type' => 'siswa', 'identifier' => '1234567890'];

    $this->post(route('register'), $payload)->assertSessionHasNoErrors();
    $this->post(route('register'), $payload)->assertSessionHasErrors(['identifier' => __('register.recently_sent')]);

    $this->travel(61)->seconds();
    $this->post(route('register'), $payload)->assertSessionHasNoErrors();

    Mail::assertSent(AccountActivationMail::class, 2);
});

it('menampilkan pesan gagal kirim tanpa error 500 jika SMTP bermasalah', function (): void {
    User::factory()->siswa()->belumAktif()->create(['username' => '0011234567890']);
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));

    $this->post(route('register'), ['account_type' => 'siswa', 'identifier' => '1234567890'])
        ->assertSessionHasErrors(['identifier' => __('register.send_failed')]);
});
