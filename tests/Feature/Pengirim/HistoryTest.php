<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Enums\RejectionReason;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\User;

it('menampilkan riwayat aspirasi pengirim dengan pencarian dan filter 3 grup sesuai D-10', function (): void {
    $category = Category::factory()->create(['name' => 'Fasilitas dan Infrastruktur']);
    $owner = User::factory()->siswa()->create();
    $other = User::factory()->siswa()->create();

    $pending = Aspiration::factory()->pending()->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
        'memo' => 'Lampu koridor lantai 2 berkedip saat jam sore.',
    ]);
    $inProgress = Aspiration::factory()->inProgress()->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
        'memo' => 'Proyektor kelas XII RPL 1 perlu kalibrasi warna.',
    ]);
    $resolved = Aspiration::factory()->resolved()->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
        'memo' => 'AC ruang praktik Lab RPL 2 mati sejak pagi.',
    ]);
    $rejected = Aspiration::factory()->rejected()->create([
        'user_id' => $owner->id,
        'category_id' => $category->id,
        'memo' => 'Usulan ubah jam istirahat siang ke pukul 12.30 WIB.',
    ]);
    $otherAspiration = Aspiration::factory()->pending()->create([
        'user_id' => $other->id,
        'category_id' => $category->id,
        'memo' => 'Milik pengirim lain tidak boleh terlihat.',
    ]);

    // Grup Selesai memuat Resolved + Rejected (badge Ditolak sesuai D-10)
    $this->actingAs($owner)
        ->get(route('pengirim.history.index', ['status' => 'selesai']))
        ->assertOk()
        ->assertSee($resolved->ticket_code)
        ->assertSee('Selesai Dieksekusi')
        ->assertSee($rejected->ticket_code)
        ->assertSee('Ditolak')
        ->assertDontSee($pending->ticket_code)
        ->assertDontSee($inProgress->ticket_code)
        ->assertDontSee($otherAspiration->ticket_code);

    // Pencarian kode tiket / kata kunci
    $this->actingAs($owner)
        ->get(route('pengirim.history.index', ['q' => 'proyektor']))
        ->assertOk()
        ->assertSee($inProgress->ticket_code)
        ->assertDontSee($resolved->ticket_code);
});

it('menampilkan detail riwayat lengkap timeline, alasan penolakan, dan bukti penyelesaian via signed URL', function (): void {
    $siswa = User::factory()->siswa()->create();
    $pj = User::factory()->pj()->create(['name' => 'Hendra Wijaya']);
    $ks = User::factory()->ks()->create(['name' => 'Ibu Kepala Sekolah']);
    $category = Category::factory()->create(['name' => 'Fasilitas dan Infrastruktur']);

    // Tiket Ditolak
    $rejected = Aspiration::factory()->rejected()->create([
        'user_id' => $siswa->id,
        'category_id' => $category->id,
        'decided_by' => $ks->id,
        'rejection_reason' => RejectionReason::LuarWewenang,
        'rejection_note' => 'Pengaturan jalan umum berada di bawah kewenangan dinas setempat.',
    ]);

    AspirationLog::factory()->create([
        'aspiration_id' => $rejected->id,
        'from_status' => null,
        'to_status' => AspirationStatus::Pending,
        'actor_id' => $siswa->id,
        'note' => 'Aspirasi dikirim pengirim.',
    ]);
    AspirationLog::factory()->create([
        'aspiration_id' => $rejected->id,
        'from_status' => AspirationStatus::Pending,
        'to_status' => AspirationStatus::Rejected,
        'actor_id' => $ks->id,
        'note' => 'Ditolak karena di luar wewenang sekolah.',
    ]);

    $this->actingAs($siswa)
        ->get(route('pengirim.history.show', $rejected))
        ->assertOk()
        ->assertSee($rejected->ticket_code)
        ->assertSee('Ditolak')
        ->assertSee(RejectionReason::LuarWewenang->label())
        ->assertSee('Pengaturan jalan umum berada di bawah kewenangan dinas setempat.')
        ->assertSee('Aspirasi dikirim pengirim.')
        ->assertSee('Ditolak karena di luar wewenang sekolah.');

    // Tiket Selesai dengan bukti penyelesaian
    $resolved = Aspiration::factory()->resolved()->create([
        'user_id' => $siswa->id,
        'category_id' => $category->id,
    ]);

    AspirationLog::factory()->create([
        'aspiration_id' => $resolved->id,
        'from_status' => AspirationStatus::InProgress,
        'to_status' => AspirationStatus::Resolved,
        'actor_id' => $pj->id,
        'note' => 'Filter dibersihkan dan freon AC sudah diisi ulang.',
    ]);

    Attachment::factory()->create([
        'aspiration_id' => $resolved->id,
        'type' => Attachment::TYPE_EVIDENCE_RESOLUTION,
        'disk' => 'private',
        'path' => 'aspirasi/2026/'.$resolved->ticket_code.'/bukti.jpg',
        'original_name' => 'foto_perbaikan_ac.jpg',
        'mime' => 'image/jpeg',
        'size' => 512000,
    ]);

    $this->actingAs($siswa)
        ->get(route('pengirim.history.show', $resolved))
        ->assertOk()
        ->assertSee('Bukti penyelesaian')
        ->assertSee('Filter dibersihkan dan freon AC sudah diisi ulang.')
        ->assertSee('foto_perbaikan_ac.jpg')
        ->assertSee('signature=', false);
});

it('melarang pengirim membuka detail aspirasi milik pengguna lain', function (): void {
    $owner = User::factory()->siswa()->create();
    $other = User::factory()->siswa()->create();
    $aspiration = Aspiration::factory()->pending()->create(['user_id' => $owner->id]);

    $this->actingAs($other)
        ->get(route('pengirim.history.show', $aspiration))
        ->assertForbidden();
});
