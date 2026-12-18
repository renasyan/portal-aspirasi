<?php

declare(strict_types=1);

use App\Enums\ActivationStatus;
use App\Mail\AccountActivationMail;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * Registrasi → klik tautan email → atur sandi → aktif.
 *
 * @return array{0: string, 1: string} [token, activation url]
 */
function registerAndGrabLink(object $test, User $user, string $type, string $identifier): array
{
    Mail::fake();
    $test->post(route('register'), ['account_type' => $type, 'identifier' => $identifier])->assertSessionHasNoErrors();

    $url = '';
    Mail::assertSent(AccountActivationMail::class, function (AccountActivationMail $mail) use ($user, &$url): bool {
        $url = $mail->activationUrl;

        return $mail->user->is($user);
    });
    preg_match('#reset-password/([^?]+)#', $url, $match);

    return [$match[1], $url];
}

it('WV-01 menolak login pengguna belum_aktif dengan pesan arahan registrasi', function (): void {
    $user = User::factory()->siswa()->belumAktif()->create();

    $this->post('/login', [
        'username' => $user->username,
        'password' => 'password',
    ])->assertSessionHasErrors(['username' => __('auth.account_pending')]);

    $this->assertGuest();
});

it('tetap mengembalikan pesan kredensial gagal jika pengguna belum aktif memasukkan kata sandi salah', function (): void {
    $user = User::factory()->siswa()->belumAktif()->create();

    $this->post('/login', [
        'username' => $user->username,
        'password' => 'salah-sandi',
    ])->assertSessionHasErrors(['username' => __('auth.failed')]);

    $this->assertGuest();
});

it('menampilkan halaman atur sandi versi aktivasi saat tautan registrasi dibuka', function (): void {
    $user = User::factory()->siswa()->belumAktif()->create(['username' => '0011234567890']);
    [, $url] = registerAndGrabLink($this, $user, 'siswa', '1234567890');

    $this->get($url)
        ->assertOk()
        ->assertSee(__('register.activate_header_title'))
        ->assertSee(__('register.activate_button'));
});

it('mengaktifkan akun langsung saat pengguna menyimpan kata sandi dari tautan, lalu bisa login', function (): void {
    $user = User::factory()->siswa()->belumAktif()->create(['username' => '0011234567890']);
    [$token] = registerAndGrabLink($this, $user, 'siswa', '1234567890');

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'SandiBaru2026',
        'password_confirmation' => 'SandiBaru2026',
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', __('register.activated'));

    $user->refresh();
    expect($user->activation_status)->toBe(ActivationStatus::Aktif)
        ->and($user->activated_at)->not->toBeNull()
        ->and($user->activated_by)->toBeNull()
        ->and(Hash::check('SandiBaru2026', $user->password))->toBeTrue();

    $this->post('/login', ['username' => $user->username, 'password' => 'SandiBaru2026'])
        ->assertRedirect(route('pengirim.home', absolute: false));
    $this->assertAuthenticatedAs($user);
});

it('tidak mengaktifkan akun jika token tautan salah atau sudah dipakai', function (): void {
    $user = User::factory()->siswa()->belumAktif()->create(['username' => '0011234567890']);
    [$token] = registerAndGrabLink($this, $user, 'siswa', '1234567890');

    $this->post(route('password.store'), [
        'token' => 'token-palsu',
        'email' => $user->email,
        'password' => 'SandiBaru2026',
        'password_confirmation' => 'SandiBaru2026',
    ])->assertSessionHasErrors('email');
    expect($user->refresh()->activation_status)->toBe(ActivationStatus::BelumAktif);

    $payload = ['token' => $token, 'email' => $user->email, 'password' => 'SandiBaru2026', 'password_confirmation' => 'SandiBaru2026'];
    $this->post(route('password.store'), $payload)->assertSessionHasNoErrors();
    $this->post(route('password.store'), $payload)->assertSessionHasErrors('email');
});

it('tidak mengaktifkan akun jika tautan sudah kedaluwarsa', function (): void {
    $user = User::factory()->siswa()->belumAktif()->create(['username' => '0011234567890']);
    [$token] = registerAndGrabLink($this, $user, 'siswa', '1234567890');

    $this->travel(61)->minutes();

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'SandiBaru2026',
        'password_confirmation' => 'SandiBaru2026',
    ])->assertSessionHasErrors('email');

    expect($user->refresh()->activation_status)->toBe(ActivationStatus::BelumAktif);
});

it('mempertahankan status aktif saat pengguna aktif mengatur ulang kata sandi dan langsung dapat login kembali', function (): void {
    Notification::fake();

    $user = User::factory()->guru()->create([
        'activation_status' => ActivationStatus::Aktif,
    ]);
    $activatedAt = $user->activated_at;

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee(__('auth.reset_header_title'))
            ->assertDontSee(__('register.activate_button'));

        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'SandiGuru2026',
            'password_confirmation' => 'SandiGuru2026',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('passwords.reset'));

        return true;
    });

    $user->refresh();
    expect($user->activation_status)->toBe(ActivationStatus::Aktif)
        ->and($user->activated_at?->toDateTimeString())->toBe($activatedAt?->toDateTimeString());

    $this->post('/login', ['username' => $user->username, 'password' => 'SandiGuru2026'])
        ->assertRedirect(route('pengirim.home', absolute: false));
    $this->assertAuthenticatedAs($user);
});
