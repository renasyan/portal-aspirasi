<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SlaPolicySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed([RoleSeeder::class, SlaPolicySeeder::class]);
});

it('WV-02 menolak siswa mengakses halaman detail dan validasi KS di /admin', function (): void {
    $siswa = User::factory()->siswa()->create();
    $aspiration = Aspiration::factory()->forwarded()->create();

    $this->actingAs($siswa)
        ->get(route('admin.aspirations.show', $aspiration))
        ->assertForbidden();

    $this->actingAs($siswa)
        ->post(route('admin.aspirations.approve', $aspiration))
        ->assertForbidden();

    $this->actingAs($siswa)
        ->post(route('admin.aspirations.reject', $aspiration), [
            'rejection_reason' => RejectionReason::TidakRelevan->value,
            'rejection_note' => 'Catatan penolakan dari siswa seharusnya ditolak.',
        ])
        ->assertForbidden();
});

it('WV-06 PJ mengoreksi label sentimen dan mencatat riwayat log', function (): void {
    $pj = User::factory()->pj()->create();
    $aspiration = Aspiration::factory()->pending()->netral()->create();

    $this->actingAs($pj)
        ->patch(route('admin.aspirations.sentiment', $aspiration), [
            'sentiment' => Sentiment::Negatif->value,
        ])
        ->assertRedirect();

    $aspiration->refresh();

    expect($aspiration->sentiment)->toBe(Sentiment::Netral)
        ->and($aspiration->sentiment_corrected)->toBe(Sentiment::Negatif);

    $this->assertDatabaseHas('aspiration_logs', [
        'aspiration_id' => $aspiration->id,
        'actor_id' => $pj->id,
        'to_status' => AspirationStatus::Pending->value,
    ]);
});

it('PJ dapat mengoreksi kategori yang berlaku untuk peran pengirim dan ditolak jika tidak berlaku', function (): void {
    $pj = User::factory()->pj()->create();
    $guru = User::factory()->guru()->create();

    $catAkademik = Category::factory()->create(['name' => 'Akademik', 'roles' => ['siswa', 'ortu', 'guru']]);
    $catFasilitas = Category::factory()->create(['name' => 'Fasilitas', 'roles' => ['siswa', 'ortu', 'guru']]);
    $catSiswaOnly = Category::factory()->create(['name' => 'Kesiswaan', 'roles' => ['siswa']]);

    $aspiration = Aspiration::factory()->pending()->create([
        'user_id' => $guru->id,
        'category_id' => $catAkademik->id,
    ]);

    // Kategori tidak berlaku untuk guru ditolak
    $this->actingAs($pj)
        ->patch(route('admin.aspirations.category', $aspiration), [
            'category_id' => $catSiswaOnly->id,
        ])
        ->assertSessionHasErrors('category_id');

    expect($aspiration->refresh()->category_id)->toBe($catAkademik->id);

    // Kategori berlaku untuk guru diterima + tercatat di log
    $this->actingAs($pj)
        ->patch(route('admin.aspirations.category', $aspiration), [
            'category_id' => $catFasilitas->id,
        ])
        ->assertRedirect();

    expect($aspiration->refresh()->category_id)->toBe($catFasilitas->id);
});

it('PJ tidak dapat meneruskan ke KS tanpa prioritas final dan berhasil setelah menetapkan prioritas', function (): void {
    $pj = User::factory()->pj()->create();
    $aspiration = Aspiration::factory()->pending()->create([
        'priority' => null,
        'priority_suggested' => Priority::Tinggi,
    ]);

    $this->actingAs($pj)
        ->post(route('admin.aspirations.forward', $aspiration), [])
        ->assertSessionHasErrors('priority');

    expect($aspiration->refresh()->forwarded_at)->toBeNull();

    $this->actingAs($pj)
        ->post(route('admin.aspirations.forward', $aspiration), [
            'priority' => Priority::Tinggi->value,
        ])
        ->assertRedirect();

    $aspiration->refresh();
    expect($aspiration->priority)->toBe(Priority::Tinggi)
        ->and($aspiration->forwarded_at)->not->toBeNull();
});

it('WV-07 KS menolak aspirasi tanpa kode alasan atau catatan gagal dan status tetap Pending', function (): void {
    $ks = User::factory()->ks()->create();
    $aspiration = Aspiration::factory()->forwarded()->create();

    $this->actingAs($ks)
        ->post(route('admin.aspirations.reject', $aspiration), [
            'rejection_reason' => '',
            'rejection_note' => '',
        ])
        ->assertSessionHasErrors(['rejection_reason', 'rejection_note']);

    expect($aspiration->refresh()->status)->toBe(AspirationStatus::Pending);
});

it('WV-08 KS menolak dengan alasan resmi menyimpan status Rejected dan tampil di detail riwayat pengirim', function (): void {
    Storage::fake('private');

    $siswa = User::factory()->siswa()->create();
    $ks = User::factory()->ks()->create();
    $aspiration = Aspiration::factory()->forwarded()->create([
        'user_id' => $siswa->id,
    ]);

    $letter = UploadedFile::fake()->create('surat-penolakan.pdf', 120, 'application/pdf');

    $this->actingAs($ks)
        ->post(route('admin.aspirations.reject', $aspiration), [
            'rejection_reason' => RejectionReason::LuarWewenang->value,
            'rejection_note' => 'Perbaikan jalan raya di luar pagar sekolah berada di bawah wewenang dinas terkait.',
            'rejection_letter' => $letter,
        ])
        ->assertRedirect();

    $aspiration->refresh();

    expect($aspiration->status)->toBe(AspirationStatus::Rejected)
        ->and($aspiration->rejection_reason)->toBe(RejectionReason::LuarWewenang)
        ->and($aspiration->decided_by)->toBe($ks->id)
        ->and($aspiration->rejectionLetters()->count())->toBe(1);

    // Tampil di Detail riwayat pengirim
    $this->actingAs($siswa)
        ->get(route('pengirim.history.show', $aspiration))
        ->assertOk()
        ->assertSee('Di luar wewenang sekolah')
        ->assertSee('Perbaikan jalan raya di luar pagar sekolah berada di bawah wewenang dinas terkait.')
        ->assertSee('surat-penolakan.pdf');
});

it('menolak semua transisi ilegal dan pemisahan wewenang PJ vs KS', function (): void {
    $pj = User::factory()->pj()->create();
    $ks = User::factory()->ks()->create();

    // KS tidak bisa memutuskan tiket yang belum diteruskan PJ
    $unforwarded = Aspiration::factory()->pending()->tinggi()->create(['forwarded_at' => null]);

    $this->actingAs($ks)
        ->post(route('admin.aspirations.approve', $unforwarded))
        ->assertSessionHasErrors('forwarded_at');

    $this->actingAs($ks)
        ->post(route('admin.aspirations.reject', $unforwarded), [
            'rejection_reason' => RejectionReason::TidakJelas->value,
            'rejection_note' => 'Uraian keluhan belum menyebutkan lokasi ruangan secara spesifik.',
        ])
        ->assertSessionHasErrors('forwarded_at');

    // PJ tidak bisa Setujui / Tolak (403)
    $forwarded = Aspiration::factory()->forwarded()->create();

    $this->actingAs($pj)
        ->post(route('admin.aspirations.approve', $forwarded))
        ->assertForbidden();

    $this->actingAs($pj)
        ->post(route('admin.aspirations.reject', $forwarded), [
            'rejection_reason' => RejectionReason::Duplikat->value,
            'rejection_note' => 'Sudah pernah dilaporkan pada tiket sebelumnya.',
        ])
        ->assertForbidden();

    // KS tidak bisa mengoreksi sentimen / meneruskan (403)
    $this->actingAs($ks)
        ->patch(route('admin.aspirations.sentiment', $unforwarded), [
            'sentiment' => Sentiment::Positif->value,
        ])
        ->assertForbidden();

    // Tiket yang sudah Rejected atau Resolved tidak bisa disetujui ulang
    $rejected = Aspiration::factory()->rejected()->create();

    $this->actingAs($ks)
        ->post(route('admin.aspirations.approve', $rejected))
        ->assertSessionHasErrors('status');

    expect($rejected->refresh()->status)->toBe(AspirationStatus::Rejected);
});

it('merender halaman detail aspirasi pending belum diteruskan untuk PJ dengan pilihan prioritas SLA', function (): void {
    $pj = User::factory()->pj()->create();
    $aspiration = Aspiration::factory()->pending()->create([
        'sentiment' => null,
        'priority_suggested' => null,
        'priority' => null,
        'forwarded_at' => null,
    ]);

    $this->actingAs($pj)
        ->get(route('admin.aspirations.show', $aspiration))
        ->assertOk()
        ->assertSee($aspiration->ticket_code)
        ->assertSee(__('admin.priority_tinggi'))
        ->assertSee(__('admin.priority_sedang'))
        ->assertSee(__('admin.priority_rendah'))
        ->assertSee(__('admin.stage_1_forward_button'));
});
