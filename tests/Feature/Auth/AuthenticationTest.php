<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\User;

it('menampilkan halaman login dengan input username berbahasa Indonesia', function (): void {
    $response = $this->get('/login');

    $response
        ->assertOk()
        ->assertSee('name="username"', false)
        ->assertSee(__('auth.header_title'))
        ->assertSee(__('auth.school_name'))
        ->assertSee(__('auth.hero_title_prefix'))
        ->assertSee(__('auth.hero_title_accent'))
        ->assertSee(__('auth.username_label'))
        ->assertSee(__('auth.password_label'))
        ->assertSee(__('auth.forgot_password'))
        ->assertSee(__('auth.login_button'))
        ->assertSee('novalidate', false)
        ->assertSee('x-show="!showPassword"', false)
        ->assertSee('x-show="showPassword"', false)
        ->assertSee('role="alert"', false)
        ->assertSee('images/auth/header-school-badge.svg', false)
        ->assertDontSee('figma.com/api/mcp/asset', false);
});

it('mengarahkan pengirim ke halaman utama setelah login dengan username', function (Role $role): void {
    $user = User::factory()->withRole($role)->create();

    $response = $this->post('/login', [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('pengirim.home', absolute: false));

    $this->get('/')->assertOk();
})->with([
    'siswa' => Role::Siswa,
    'ortu' => Role::Ortu,
    'guru' => Role::Guru,
]);

it('mengarahkan admin ke beranda admin setelah login dengan username', function (Role $role): void {
    $user = User::factory()->withRole($role)->create();

    $response = $this->post('/login', [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('admin.beranda', absolute: false));

    $this->get('/admin')->assertOk();
})->with([
    'pj' => Role::Pj,
    'ks' => Role::Ks,
]);

it('menolak login dengan kata sandi salah', function (): void {
    $user = User::factory()->siswa()->create();

    $response = $this->post('/login', [
        'username' => $user->username,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('username');
});

it('menolak login menggunakan alamat email alih-alih username', function (): void {
    $user = User::factory()->siswa()->create();

    $response = $this->post('/login', [
        'username' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('username');
});

it('menolak login jika akun belum memiliki peran terdaftar', function (): void {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors([
        'username' => __('auth.no_role'),
    ]);
});

it('menolak pengirim mengakses area admin dengan 403', function (Role $role): void {
    $user = User::factory()->withRole($role)->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();
})->with([
    'siswa' => Role::Siswa,
    'ortu' => Role::Ortu,
    'guru' => Role::Guru,
]);

it('menolak admin mengakses halaman pengirim dengan 403', function (Role $role): void {
    $user = User::factory()->withRole($role)->create();

    $this->actingAs($user)
        ->get('/')
        ->assertForbidden();
})->with([
    'pj' => Role::Pj,
    'ks' => Role::Ks,
]);

it('mengarahkan tamu ke halaman login saat mengakses beranda atau admin', function (): void {
    $this->get('/')->assertRedirect(route('login'));
    $this->get('/admin')->assertRedirect(route('login'));
});

it('membatasi percobaan login yang gagal berulang kali berdasarkan username', function (): void {
    $user = User::factory()->siswa()->create();

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post('/login', [
            'username' => $user->username,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('username');
    }

    $response = $this->post('/login', [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('username');
});

it('mengarahkan rute dashboard sesuai peran dan menolak akun tanpa peran', function (): void {
    $siswa = User::factory()->siswa()->create();
    $pj = User::factory()->pj()->create();
    $tanpaPeran = User::factory()->create();

    $this->actingAs($siswa)->get('/dashboard')->assertRedirect(route('pengirim.home'));
    $this->actingAs($pj)->get('/dashboard')->assertRedirect(route('admin.beranda'));
    $this->actingAs($tanpaPeran)->get('/dashboard')->assertForbidden();
});

it('dapat keluar dan diarahkan ke halaman login', function (): void {
    $user = User::factory()->siswa()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});
