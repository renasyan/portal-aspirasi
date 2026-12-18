<?php

declare(strict_types=1);

use App\Enums\ActivationStatus;
use App\Enums\Role;
use App\Mail\AccountActivationMail;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->pj = User::factory()->pj()->create();
});

function importCsv(object $test, string $content): array
{
    $test->actingAs($test->pj)
        ->post(route('admin.accounts.import'), ['file' => UploadedFile::fake()->createWithContent('akun.csv', $content)])
        ->assertRedirect();

    return session('import_errors', []);
}

// ---------- Tambah akun satuan ----------

it('menampilkan tombol tambah akun, impor CSV, dan unduh template di halaman akun', function (): void {
    $this->actingAs($this->pj)
        ->get(route('admin.accounts.index'))
        ->assertOk()
        ->assertSee(__('accounts.btn_add_account'))
        ->assertSee(__('accounts.btn_import_csv'))
        ->assertSee(route('admin.accounts.template'));
});

it('menambah akun siswa satuan dengan username 001 + NISN dan status belum aktif', function (): void {
    $this->actingAs($this->pj)
        ->post(route('admin.accounts.store'), [
            'role' => 'siswa',
            'identifier' => '1234567890',
            'name' => 'Nadia Putri',
            'email' => ' Nadia.Putri@Gmail.com ',
            'class_name' => 'XI RPL 1',
        ])
        ->assertSessionHasNoErrors('default')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    $user = User::query()->where('username', '0011234567890')->firstOrFail();
    expect($user->name)->toBe('Nadia Putri')
        ->and($user->email)->toBe('nadia.putri@gmail.com')
        ->and($user->class_name)->toBe('XI RPL 1')
        ->and($user->activation_status)->toBe(ActivationStatus::BelumAktif)
        ->and($user->hasRole(Role::Siswa->value))->toBeTrue();
});

it('membuat username orang tua 002 + NISN dan guru = NIP', function (): void {
    $this->actingAs($this->pj)->post(route('admin.accounts.store'), [
        'role' => 'ortu', 'identifier' => '1234567890', 'name' => 'Ibu Siti', 'email' => 'siti@gmail.com',
    ])->assertSessionHasNoErrors();
    $this->actingAs($this->pj)->post(route('admin.accounts.store'), [
        'role' => 'guru', 'identifier' => '198501012010011001', 'name' => 'Budi, S.Pd.', 'email' => 'budi@gmail.com',
    ])->assertSessionHasNoErrors();

    expect(User::query()->where('username', '0021234567890')->first()?->hasRole('ortu'))->toBeTrue()
        ->and(User::query()->where('username', '198501012010011001')->first()?->hasRole('guru'))->toBeTrue();
});

it('akun yang ditambah PJ bisa langsung registrasi dan menerima tautan aktivasi', function (): void {
    Mail::fake();

    $this->actingAs($this->pj)->post(route('admin.accounts.store'), [
        'role' => 'siswa', 'identifier' => '1234567890', 'name' => 'Nadia', 'email' => 'nadia@gmail.com',
    ]);
    auth()->logout();

    $this->post(route('register'), ['account_type' => 'siswa', 'identifier' => '1234567890'])->assertSessionHasNoErrors();

    Mail::assertSent(AccountActivationMail::class, fn (AccountActivationMail $mail): bool => $mail->hasTo('nadia@gmail.com'));
});

it('menolak tambah akun dengan NISN bukan 10 digit, NISN/email kembar, atau peran petugas', function (array $payload, string $field): void {
    User::factory()->siswa()->create(['username' => '0011234567890', 'email' => 'ada@gmail.com']);

    $this->actingAs($this->pj)
        ->post(route('admin.accounts.store'), $payload + ['name' => 'Uji', 'email' => 'baru@gmail.com'])
        ->assertSessionHasErrorsIn('createAccount', [$field]);

    expect(User::query()->where('email', 'baru@gmail.com')->exists())->toBeFalse();
})->with([
    'nisn 9 digit' => [['role' => 'siswa', 'identifier' => '123456789'], 'identifier'],
    'nisn berhuruf' => [['role' => 'siswa', 'identifier' => '12345abcde'], 'identifier'],
    'nisn sudah ada' => [['role' => 'siswa', 'identifier' => '1234567890'], 'identifier'],
    'email sudah dipakai' => [['role' => 'siswa', 'identifier' => '9999999999', 'email' => 'ada@gmail.com'], 'email'],
    'peran pj' => [['role' => 'pj', 'identifier' => '1234567890'], 'role'],
]);

it('hanya PJ yang boleh menambah akun dan mengunduh template', function (): void {
    $ks = User::factory()->ks()->create();

    $this->actingAs($ks)->post(route('admin.accounts.store'), [
        'role' => 'siswa', 'identifier' => '1234567890', 'name' => 'X', 'email' => 'x@gmail.com',
    ])->assertForbidden();
    $this->actingAs($ks)->get(route('admin.accounts.template'))->assertForbidden();
});

// ---------- Template CSV ----------

it('mengunduh template CSV yang langsung bisa diimpor ulang', function (): void {
    $response = $this->actingAs($this->pj)->get(route('admin.accounts.template'));

    $response->assertOk()->assertDownload('template-akun-portal-aspirasi.csv');
    $csv = $response->streamedContent();

    expect($csv)->toStartWith("sep=,\r\nperan,nisn_nip,nama,email,kelas\r\n")
        ->and(substr_count($csv, "\r\n"))->toBe(5);

    // Template apa adanya → 3 akun contoh dibuat, tanpa error.
    $errors = importCsv($this, $csv);

    expect($errors)->toBe([])
        ->and(User::query()->where('username', '0010012345678')->exists())->toBeTrue()
        ->and(User::query()->where('username', '0020012345678')->exists())->toBeTrue()
        ->and(User::query()->where('username', '198501012010011001')->exists())->toBeTrue();
});

// ---------- Impor CSV ----------

it('mengimpor format template dengan pemisah koma', function (): void {
    $errors = importCsv($this, implode("\n", [
        'peran,nisn_nip,nama,email,kelas',
        'siswa,1234567890,Nadia Putri,nadia@gmail.com,XI RPL 1',
        'ortu,1234567890,Ibu Siti,siti@gmail.com,',
        'guru,198501012010011001,Budi Santoso,budi@gmail.com,',
    ]));

    expect($errors)->toBe([])
        ->and(User::query()->where('username', '0011234567890')->first()?->class_name)->toBe('XI RPL 1')
        ->and(User::query()->where('username', '0021234567890')->first()?->hasRole('ortu'))->toBeTrue()
        ->and(User::query()->where('username', '198501012010011001')->first()?->activation_status)->toBe(ActivationStatus::BelumAktif);
});

it('membaca CSV hasil Excel Indonesia: titik koma, BOM, nol depan hilang, dan ".0"', function (): void {
    $errors = importCsv($this, "\xEF\xBB\xBF".implode("\r\n", [
        'Peran;NISN_NIP;Nama;Email;Kelas',
        'Siswa;12345678;Nadia Putri;NADIA@GMAIL.COM;XI RPL 1',  // 0012345678 kehilangan "00"
        'Orang Tua;12345678.0;Ibu Siti;siti@gmail.com;',          // ".0" dari angka
        "guru;'198501012010011001;Budi;budi@gmail.com;",          // apostrof teks Excel
    ]));

    expect($errors)->toBe([])
        ->and(User::query()->where('username', '0010012345678')->first()?->email)->toBe('nadia@gmail.com')
        ->and(User::query()->where('username', '0020012345678')->exists())->toBeTrue()
        ->and(User::query()->where('username', '198501012010011001')->exists())->toBeTrue();
});

it('melewati baris bermasalah dengan pesan per baris dan tetap mengimpor baris yang benar', function (): void {
    User::factory()->siswa()->create(['username' => '0019999999999', 'email' => 'terpakai@gmail.com']);

    $errors = importCsv($this, implode("\n", [
        'peran,nisn_nip,nama,email,kelas',
        'siswa,1111111111,Benar,benar@gmail.com,X RPL 1',     // 2 ok
        'guru,1.98501E+17,Notasi Ilmiah,nip@gmail.com,',     // 3 E+
        'kepsek,2222222222,Peran Salah,salah@gmail.com,',    // 4 peran
        'siswa,12345678901,Kepanjangan,panjang@gmail.com,',  // 5 > 10 digit
        'siswa,3333333333,Email Salah,bukan-email,',         // 6 email
        'siswa,1111111111,Kembar,kembar@gmail.com,',         // 7 NISN kembar dgn baris 2
        'siswa,4444444444,Email Kembar,benar@gmail.com,',    // 8 email kembar dgn baris 2
        'siswa,5555555555,Email Terpakai,terpakai@gmail.com,', // 9 email milik akun lain
        ',6666666666,Tanpa Peran,tanpa@gmail.com,',          // 10 peran kosong
        'siswa,7777777777,,tanpanama@gmail.com,',            // 11 akun baru tanpa nama
    ]));

    expect(User::query()->where('username', '0011111111111')->exists())->toBeTrue()
        ->and($errors)->toHaveCount(9)
        ->and($errors[0])->toContain('Baris 3')->toContain('notasi ilmiah')
        ->and($errors[1])->toContain('Baris 4')->toContain('kepsek')
        ->and($errors[2])->toContain('Baris 5')->toContain('lebih dari 10 digit')
        ->and($errors[3])->toContain('Baris 6')->toContain('bukan-email')
        ->and($errors[4])->toContain('Baris 7')->toContain('baris 2')
        ->and($errors[5])->toContain('Baris 8')->toContain('baris 2')
        ->and($errors[6])->toContain('Baris 9')->toContain('sudah dipakai')
        ->and($errors[7])->toContain('Baris 10')->toContain('peran wajib')
        ->and($errors[8])->toContain('Baris 11')->toContain('lengkapi kolom nama');
});

it('memperbarui email akun yang sudah ada tanpa mengubah status atau peran', function (): void {
    $siswa = User::factory()->siswa()->create([
        'username' => '0011234567890',
        'email' => 'salah.ketik@gmial.com',
        'activation_status' => ActivationStatus::Aktif,
    ]);

    $errors = importCsv($this, "peran,nisn_nip,nama,email,kelas\nsiswa,1234567890,Nama Diabaikan,benar@gmail.com,\n");

    $siswa->refresh();
    expect($errors)->toBe([])
        ->and($siswa->email)->toBe('benar@gmail.com')
        ->and($siswa->activation_status)->toBe(ActivationStatus::Aktif)
        ->and(session('status'))->toContain('1 email diperbarui');
});

it('menolak baris yang perannya berbeda dari akun yang sudah ada', function (): void {
    User::factory()->siswa()->create(['username' => '198501012010011001']);

    $errors = importCsv($this, "peran,nisn_nip,nama,email\nguru,198501012010011001,Budi,budi@gmail.com\n");

    expect($errors[0] ?? '')->toContain('sudah terdaftar sebagai Siswa');
});

it('menolak header yang tidak dikenali', function (): void {
    $errors = importCsv($this, "kolom1,kolom2\na,b\n");

    expect($errors)->toBe([__('accounts.import_bad_header')]);
});
