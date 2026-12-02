<?php

declare(strict_types=1);

use App\Enums\ActivationStatus;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('menampilkan halaman lupa kata sandi berbahasa Indonesia dengan Heroicons', function (): void {
    $response = $this->get('/forgot-password');

    $response
        ->assertOk()
        ->assertSee(__('auth.forgot_header_title'))
        ->assertSee(__('auth.forgot_hero_prefix'))
        ->assertSee(__('auth.send_reset_link_button'))
        ->assertSee('<svg', false)
        ->assertDontSee('figma.com/api/mcp/asset', false);
});

it('mengirim tautan atur ulang kata sandi ke email terdaftar', function (): void {
    Notification::fake();

    $user = User::factory()->siswa()->create();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertSentTo($user, ResetPassword::class);
});

it('menampilkan halaman atur ulang kata sandi sesuai desain Figma 340:2', function (): void {
    Notification::fake();

    $user = User::factory()->siswa()->belumAktif()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $response = $this->get('/reset-password/'.$notification->token.'?email='.urlencode($user->email));

        $response
            ->assertOk()
            ->assertSee(__('auth.reset_header_title'))
            ->assertSee(__('auth.reset_hero_prefix'))
            ->assertSee(__('auth.reset_hero_accent'))
            ->assertSee(__('auth.new_password_label'))
            ->assertSee(__('auth.confirm_password_label'))
            ->assertSee(__('auth.relogin_link'))
            ->assertSee(__('auth.save_password_button'))
            ->assertSee(__('auth.activation_help_footer'))
            ->assertSee('<svg', false)
            ->assertDontSee('figma.com/api/mcp/asset', false);

        return true;
    });
});

it('mengatur ulang kata sandi dengan token yang valid', function (): void {
    Notification::fake();

    $user = User::factory()->siswa()->create([
        'activation_status' => ActivationStatus::Aktif,
    ]);

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});
