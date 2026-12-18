<?php

declare(strict_types=1);

use App\Models\Aspiration;
use App\Models\Category;
use App\Models\User;

it('menampilkan beranda pengirim lengkap dengan kartu memo, cara kerja, dan identitas untuk siswa, ortu, dan guru', function (): void {
    $siswa = User::factory()->siswa()->create(['name' => 'Ahmad Fauzi', 'class_name' => 'XII RPL 1']);
    $ortu = User::factory()->ortu()->create(['name' => 'Ratna Sari']);
    $guru = User::factory()->guru()->create(['name' => 'Dewi Lestari']);

    foreach ([$siswa, $ortu, $guru] as $user) {
        $this->actingAs($user)
            ->get(route('pengirim.home'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('Memo aspirasi')
            ->assertSee('Respon 3×24 jam')
            ->assertSee('bikin terganggu.')
            ->assertSee('Tulis aspirasi')
            ->assertSee('Riwayat aspirasi')
            ->assertSee('Cara kerja aspirasi')
            ->assertSee('Menunggu respon')
            ->assertSee('Sedang diproses')
            ->assertSee('Beranda')
            ->assertSee('Tambah')
            ->assertSee('Riwayat');
    }
});

it('hanya menampilkan aspirasi milik pengirim yang sedang masuk, kabar terbaru sekolah, dan menyaring 3 grup status sesuai D-10', function (): void {
    $category = Category::factory()->create(['name' => 'Fasilitas dan Infrastruktur']);
    $owner = User::factory()->siswa()->create();
    $other = User::factory()->siswa()->create();

    $pending = Aspiration::factory()->pending()->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
        'memo' => 'Lampu koridor Gedung A lantai 2 redup saat sore hari.',
    ]);
    $inProgress = Aspiration::factory()->inProgress()->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
        'memo' => 'Modul praktikum jaringan belum dibagikan sebelum kelas.',
    ]);
    $resolved = Aspiration::factory()->resolved()->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
        'memo' => 'AC ruang praktik Lab RPL 2 mati saat ujian berlangsung.',
    ]);
    $rejected = Aspiration::factory()->rejected()->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
        'memo' => 'Usulan ubah jam istirahat siang menjadi pukul 12.30 WIB.',
    ]);
    $otherTicket = Aspiration::factory()->pending()->create([
        'user_id' => $other->id,
        'category_id' => $category->id,
        'memo' => 'Tiket milik siswa lain yang tidak boleh tampil di beranda.',
    ]);

    // Semua (4 tiket milik owner <= 6 sehingga tombol Lihat semua disembunyikan, Kabar terbaru muncul)
    $this->actingAs($owner)
        ->get(route('pengirim.home'))
        ->assertOk()
        ->assertDontSee('Lihat semua (4)')
        ->assertSee('Kabar terbaru dari sekolah')
        ->assertSee($pending->ticket_code)
        ->assertSee($inProgress->ticket_code)
        ->assertSee($resolved->ticket_code)
        ->assertSee($rejected->ticket_code)
        ->assertDontSee($otherTicket->ticket_code);

    // Filter Menunggu (hanya Pending, badge Diterima)
    $this->actingAs($owner)
        ->get(route('pengirim.home', ['status' => 'menunggu']))
        ->assertOk()
        ->assertSee($pending->ticket_code)
        ->assertSee('Diterima')
        ->assertDontSee($inProgress->ticket_code);

    // Filter Diproses (Approved + InProgress)
    $this->actingAs($owner)
        ->get(route('pengirim.home', ['status' => 'diproses']))
        ->assertOk()
        ->assertSee($inProgress->ticket_code)
        ->assertSee('Sedang Diproses')
        ->assertDontSee($pending->ticket_code);

    // Filter Selesai (Resolved + Rejected dengan badge Ditolak sesuai D-10)
    $this->actingAs($owner)
        ->get(route('pengirim.home', ['status' => 'selesai']))
        ->assertOk()
        ->assertSee($resolved->ticket_code)
        ->assertSee('Selesai Dieksekusi')
        ->assertSee($rejected->ticket_code)
        ->assertSee('Ditolak')
        ->assertDontSee($pending->ticket_code);
});

it('menampilkan tombol Lihat semua pada beranda hanya saat jumlah aspirasi melebihi 6', function (): void {
    $category = Category::factory()->create(['name' => 'Fasilitas dan Infrastruktur']);
    $owner = User::factory()->siswa()->create();

    Aspiration::factory()->pending()->count(7)->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
    ]);

    $this->actingAs($owner)
        ->get(route('pengirim.home'))
        ->assertOk()
        ->assertSee('Lihat semua (7)');
});
