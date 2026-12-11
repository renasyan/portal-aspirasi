<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Models\Aspiration;
use App\Models\Holiday;
use App\Models\SlaPolicy;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SlaPolicySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed([RoleSeeder::class, SlaPolicySeeder::class]);
});

it('WV-09 KS menyetujui aspirasi prioritas Tinggi mengatur status Approved dan sla_due_at +3 hari kerja', function (): void {
    // Senin, 9 Nov 2026 pukul 09:00 WIB -> +3 hari kerja = Kamis, 12 Nov 2026 pukul 09:00 WIB
    Carbon::setTestNow(Carbon::parse('2026-11-09 09:00:00', 'Asia/Jakarta'));

    $ks = User::factory()->ks()->create();
    $aspiration = Aspiration::factory()->forwarded()->tinggi()->create();

    $this->actingAs($ks)
        ->post(route('admin.aspirations.approve', $aspiration))
        ->assertRedirect();

    $aspiration->refresh();

    expect($aspiration->status)->toBe(AspirationStatus::Approved)
        ->and($aspiration->decided_by)->toBe($ks->id)
        ->and($aspiration->sla_due_at?->timezone('Asia/Jakarta')->toDateTimeString())
        ->toBe('2026-11-12 09:00:00');

    Carbon::setTestNow();
});

it('perhitungan sla_due_at membaca sla_policies dan melompati akhir pekan serta hari libur', function (): void {
    // Kamis, 12 Nov 2026 -> +3 hari kerja dengan Jumat 13 Nov libur:
    // Jum 13 (libur), Sab 14 (akhir pekan), Min 15 (akhir pekan), Sen 16 (1), Sel 17 (2), Rab 18 (3)
    Carbon::setTestNow(Carbon::parse('2026-11-12 10:00:00', 'Asia/Jakarta'));

    Holiday::query()->create([
        'date' => '2026-11-13',
        'description' => 'Cuti bersama sekolah',
    ]);

    SlaPolicy::query()->where('priority', Priority::Tinggi->value)->update(['days' => 3]);

    $ks = User::factory()->ks()->create();
    $aspiration = Aspiration::factory()->forwarded()->tinggi()->create();

    $this->actingAs($ks)
        ->post(route('admin.aspirations.approve', $aspiration))
        ->assertRedirect();

    expect($aspiration->refresh()->sla_due_at?->timezone('Asia/Jakarta')->toDateString())
        ->toBe('2026-11-18');

    Carbon::setTestNow();
});

it('PJ mencatat tindak lanjut mengubah Approved menjadi InProgress dan mencatat progres tambahan', function (): void {
    $pj = User::factory()->pj()->create();
    $aspiration = Aspiration::factory()->approved()->tinggi()->create();

    $this->actingAs($pj)
        ->post(route('admin.aspirations.follow-up', $aspiration), [
            'note' => 'Teknisi menjadwalkan penggantian switch Lab RPL 1.',
        ])
        ->assertRedirect();

    expect($aspiration->refresh()->status)->toBe(AspirationStatus::InProgress);

    // Progres kedua saat sudah InProgress tetap diperbolehkan
    $this->actingAs($pj)
        ->post(route('admin.aspirations.follow-up', $aspiration), [
            'note' => 'Unit switch baru sudah tiba dan sedang dipasang.',
        ])
        ->assertRedirect();

    expect($aspiration->refresh()->status)->toBe(AspirationStatus::InProgress)
        ->and($aspiration->logs()->count())->toBeGreaterThanOrEqual(2);
});

it('WV-10 PJ menutup tiket tanpa bukti ditolak dan status tetap InProgress', function (): void {
    $pj = User::factory()->pj()->create();
    $aspiration = Aspiration::factory()->inProgress()->tinggi()->create();

    $this->actingAs($pj)
        ->post(route('admin.aspirations.resolve', $aspiration), [
            'note' => 'Sudah diperbaiki namun belum melampirkan foto.',
        ])
        ->assertSessionHasErrors('evidence');

    expect($aspiration->refresh()->status)->toBe(AspirationStatus::InProgress)
        ->and($aspiration->resolved_at)->toBeNull();
});

it('WV-11 PJ menutup tiket dengan bukti mengubah status Resolved dan bukti tampil ke pengirim via signed URL', function (): void {
    Storage::fake('private');

    $siswa = User::factory()->siswa()->create();
    $pj = User::factory()->pj()->create();
    $aspiration = Aspiration::factory()->inProgress()->tinggi()->create([
        'user_id' => $siswa->id,
    ]);

    $evidence = UploadedFile::fake()->create('bukti-perbaikan.pdf', 250, 'application/pdf');

    $this->actingAs($pj)
        ->post(route('admin.aspirations.resolve', $aspiration), [
            'evidence' => $evidence,
            'note' => 'Switch 24-port selesai diganti dan koneksi stabil.',
        ])
        ->assertRedirect();

    $aspiration->refresh();
    $attachment = $aspiration->resolutionAttachments()->first();

    expect($aspiration->status)->toBe(AspirationStatus::Resolved)
        ->and($aspiration->resolved_at)->not->toBeNull()
        ->and($attachment)->not->toBeNull();

    Storage::disk('private')->assertExists($attachment->path);

    // Pengirim melihat bukti di detail riwayat dan dapat mengunduhnya lewat signed URL
    $this->actingAs($siswa)
        ->get(route('pengirim.history.show', $aspiration))
        ->assertOk()
        ->assertSee('bukti-perbaikan.pdf');

    $this->actingAs($siswa)
        ->get($attachment->signedUrl())
        ->assertOk();
});

it('WV-12 tiket Tinggi belum selesai setelah 4 hari kerja menampilkan tanda Lewat SLA di antrean dan beranda', function (): void {
    // Senin 9 Nov 2026 09:00 WIB disetujui -> sla_due_at = Kamis 12 Nov 2026 09:00 WIB
    $this->travelTo(Carbon::parse('2026-11-09 09:00:00', 'Asia/Jakarta'));

    $ks = User::factory()->ks()->create();
    $pj = User::factory()->pj()->create();
    $aspiration = Aspiration::factory()->forwarded()->tinggi()->create();

    $this->actingAs($ks)
        ->post(route('admin.aspirations.approve', $aspiration))
        ->assertRedirect();

    // Maju 4 hari kerja ke Jumat 13 Nov 2026 10:00 WIB (belum selesai)
    $this->travelTo(Carbon::parse('2026-11-13 10:00:00', 'Asia/Jakarta'));

    $this->actingAs($pj)
        ->get(route('admin.queue.index'))
        ->assertOk()
        ->assertSee($aspiration->ticket_code)
        ->assertSee('Lewat SLA');

    $this->actingAs($pj)
        ->get(route('admin.beranda'))
        ->assertOk()
        ->assertSee($aspiration->ticket_code)
        ->assertSee('Lewat SLA');
});

it('menolak resolve langsung dari Approved tanpa InProgress dan menolak akses KS pada aksi PJ', function (): void {
    Storage::fake('private');

    $pj = User::factory()->pj()->create();
    $ks = User::factory()->ks()->create();
    $approved = Aspiration::factory()->approved()->tinggi()->create();
    $evidence = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');

    // Tidak bisa langsung resolve dari Approved
    $this->actingAs($pj)
        ->post(route('admin.aspirations.resolve', $approved), [
            'evidence' => $evidence,
        ])
        ->assertSessionHasErrors('status');

    expect($approved->refresh()->status)->toBe(AspirationStatus::Approved);

    // KS tidak bisa tindak lanjut atau resolve (403)
    $this->actingAs($ks)
        ->post(route('admin.aspirations.follow-up', $approved), [
            'note' => 'KS tidak berwenang menindaklanjuti.',
        ])
        ->assertForbidden();
});
