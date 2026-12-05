<?php

declare(strict_types=1);

use App\Enums\ActivationStatus;
use App\Enums\Role;
use App\Mail\AccountActivationCodeMail;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

it('hanya mengizinkan PJ mengakses halaman manajemen akun', function (): void {
    $pj = User::factory()->pj()->create();
    $ks = User::factory()->ks()->create();
    $siswa = User::factory()->siswa()->create();

    $this->get(route('admin.accounts.index'))->assertRedirect(route('login'));
    $this->actingAs($ks)->get(route('admin.accounts.index'))->assertForbidden();
    $this->actingAs($siswa)->get(route('admin.accounts.index'))->assertForbidden();

    $this->actingAs($pj)
        ->get(route('admin.accounts.index'))
        ->assertOk()
        ->assertSee('Manajemen')
        ->assertSee('Tingkat aktivasi akun');
});

it('menghitung tingkat aktivasi akun pengirim dibanding target 75 persen', function (): void {
    $pj = User::factory()->pj()->create();
    User::factory()->ks()->create();

    // 3 aktif, 1 menunggu_aktivasi = 75,0% (capai target 75%)
    User::factory()->siswa()->count(3)->create(['activation_status' => ActivationStatus::Aktif]);
    User::factory()->ortu()->menungguAktivasi()->create();

    $this->actingAs($pj)
        ->get(route('admin.accounts.index'))
        ->assertOk()
        ->assertSee('75,0%')
        ->assertSee('Capai target 75%')
        ->assertSee('3 dari 4 akun warga sekolah telah aktif.');

    // Tambah 1 belum_aktif -> 3/5 = 60,0% (belum capai target 75%)
    User::factory()->guru()->belumAktif()->create();

    $this->actingAs($pj)
        ->get(route('admin.accounts.index'))
        ->assertOk()
        ->assertSee('60,0%')
        ->assertSee('Belum capai target 75%');
});

it('menyaring daftar pengguna berdasarkan status aktivasi, peran, dan pencarian', function (): void {
    $pj = User::factory()->pj()->create();
    $nadia = User::factory()->siswa()->belumAktif()->create([
        'name' => 'Nadia Putri',
        'username' => '00120231029',
        'class_name' => 'XI TKJ 2',
    ]);
    $ratna = User::factory()->ortu()->menungguAktivasi()->create([
        'name' => 'Ratna Sari',
        'username' => '00220231044',
    ]);
    $budi = User::factory()->guru()->create([
        'name' => 'Budi Santoso',
        'username' => '199105222019032008',
    ]);

    $this->actingAs($pj)
        ->get(route('admin.accounts.index', ['status' => ActivationStatus::MenungguAktivasi->value]))
        ->assertOk()
        ->assertSee($ratna->name)
        ->assertDontSee($nadia->name)
        ->assertDontSee($budi->name);

    $this->actingAs($pj)
        ->get(route('admin.accounts.index', ['role' => Role::Guru->value]))
        ->assertOk()
        ->assertSee($budi->name)
        ->assertDontSee($nadia->name);

    $this->actingAs($pj)
        ->get(route('admin.accounts.index', ['q' => 'nadia']))
        ->assertOk()
        ->assertSee($nadia->username)
        ->assertDontSee($ratna->name);
});

it('mengimpor email dari berkas CSV untuk memperbarui dan menambah akun pengirim', function (): void {
    $pj = User::factory()->pj()->create();
    $existing = User::factory()->siswa()->belumAktif()->create([
        'username' => '00120241001',
        'email' => 'lama@siswa.baitulaziz.sch.id',
    ]);

    $csv = implode("\n", [
        'username,name,email,role,class_name',
        '00120241001,Siswa Lama,baru@siswa.baitulaziz.sch.id,siswa,XI RPL 1',
        '00220241002,Ibu Siti,siti.ortu@gmail.com,ortu,Wali XI RPL 1',
        '00120241999,Invalid Row,bukan-email,siswa,X RPL 1',
    ]);

    $file = UploadedFile::fake()->createWithContent('emails.csv', $csv);

    $this->actingAs($pj)
        ->post(route('admin.accounts.import'), ['file' => $file])
        ->assertRedirect();

    expect($existing->fresh()->email)->toBe('baru@siswa.baitulaziz.sch.id');

    $created = User::query()->where('username', '00220241002')->first();
    expect($created)->not->toBeNull()
        ->and($created->email)->toBe('siti.ortu@gmail.com')
        ->and($created->activation_status)->toBe(ActivationStatus::BelumAktif)
        ->and($created->hasRole(Role::Ortu->value))->toBeTrue();
});

it('memperbarui email pengguna satuan oleh PJ', function (): void {
    $pj = User::factory()->pj()->create();
    $siswa = User::factory()->siswa()->belumAktif()->create([
        'email' => 'lama@example.com',
    ]);

    $this->actingAs($pj)
        ->patch(route('admin.accounts.email', $siswa), [
            'email' => 'baru.aktif@siswa.baitulaziz.sch.id',
        ])
        ->assertRedirect();

    expect($siswa->fresh()->email)->toBe('baru.aktif@siswa.baitulaziz.sch.id');
});

it('mengirim kode aktivasi berisi username dan tautan reset sandi melalui email', function (): void {
    Mail::fake();

    $pj = User::factory()->pj()->create();
    $belumAktif = User::factory()->siswa()->belumAktif()->create([
        'username' => '00120249999',
        'email' => 'siswa.baru@baitulaziz.sch.id',
    ]);
    $sudahAktif = User::factory()->siswa()->create([
        'email' => 'sudah.aktif@baitulaziz.sch.id',
    ]);

    $this->actingAs($pj)
        ->post(route('admin.accounts.send-code'), [
            'user_ids' => [$belumAktif->id, $sudahAktif->id],
        ])
        ->assertRedirect();

    Mail::assertSent(AccountActivationCodeMail::class, 1);
    Mail::assertSent(AccountActivationCodeMail::class, function (AccountActivationCodeMail $mail) use ($belumAktif): bool {
        return $mail->hasTo($belumAktif->email)
            && $mail->user->username === '00120249999'
            && str_contains($mail->resetUrl, 'reset-password');
    });
});

it('mengaktifkan akun satuan dan massal serta mencatat waktu dan petugas aktivasi', function (): void {
    $pj = User::factory()->pj()->create();
    $userA = User::factory()->siswa()->menungguAktivasi()->create();
    $userB = User::factory()->ortu()->menungguAktivasi()->create();
    $userC = User::factory()->guru()->belumAktif()->create();

    // Aktivasi satuan
    $this->actingAs($pj)
        ->post(route('admin.accounts.activate'), [
            'user_ids' => [$userC->id],
        ])
        ->assertRedirect();

    $userC->refresh();
    expect($userC->activation_status)->toBe(ActivationStatus::Aktif)
        ->and($userC->activated_at)->not->toBeNull()
        ->and($userC->activated_by)->toBe($pj->id);

    // Aktivasi massal semua menunggu_aktivasi
    $this->actingAs($pj)
        ->post(route('admin.accounts.activate'), [
            'scope' => 'menunggu_aktivasi',
        ])
        ->assertRedirect();

    foreach ([$userA, $userB] as $target) {
        $target->refresh();
        expect($target->activation_status)->toBe(ActivationStatus::Aktif)
            ->and($target->activated_at)->not->toBeNull()
            ->and($target->activated_by)->toBe($pj->id);
    }
});
